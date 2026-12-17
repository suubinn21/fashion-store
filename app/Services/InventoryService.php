<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Repositories\InventoryRepository;
use App\Repositories\OrderRepository;

class InventoryService
{
    private InventoryRepository $inventory;
    private OrderRepository $orders;
    private AuditService $audit;

    public function __construct()
    {
        $this->inventory = new InventoryRepository();
        $this->orders = new OrderRepository();
        $this->audit = new AuditService();
    }

    /**
     * MUST be called inside an open Database transaction.
     * Sorts variant_id ascending before SELECT ... FOR UPDATE to avoid deadlocks.
     *
     * @param array<int, array{variant_id: int, quantity: int}> $items
     */
    public function reserveForOrder(int $orderId, array $items, int $ttlMinutes): void
    {
        usort($items, static fn($a, $b) => (int) $a['variant_id'] <=> (int) $b['variant_id']);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + ($ttlMinutes * 60));

        foreach ($items as $item) {
            $variantId = (int) $item['variant_id'];
            $qty = (int) $item['quantity'];
            if ($qty <= 0) {
                throw new AppException('Số lượng đặt hàng phải lớn hơn 0.', 422);
            }

            $inv = $this->inventory->lockByVariantId($variantId);
            if (!$inv || (int) $inv['variant_status'] !== 1 || $inv['product_status'] !== 'active') {
                throw new AppException("Sản phẩm biến thể #{$variantId} hiện ngừng kinh doanh.", 409);
            }

            $available = (int) $inv['on_hand'] - (int) $inv['reserved'];
            if ($available < $qty) {
                throw new AppException("SKU {$inv['sku']} ({$inv['product_name']}) chỉ còn {$available} sản phẩm khả dụng.", 409);
            }

            $newReserved = (int) $inv['reserved'] + $qty;
            $this->inventory->updateQuantities($variantId, (int) $inv['on_hand'], $newReserved);
            $this->inventory->createReservation($orderId, $variantId, $qty, $expiresAt);
        }
    }

    /**
     * Atomically consumes ACTIVE reservations and deducts physical on_hand & reserved.
     */
    public function consumeReservationForExport(int $orderId, int $actorId): void
    {
        Database::transaction(function () use ($orderId, $actorId): void {
            $order = $this->orders->findById($orderId, true);
            if (!$order) {
                throw new AppException('Không tìm thấy đơn hàng.', 404);
            }
            if (in_array($order['order_status'], ['cancelled', 'returned'], true)) {
                throw new AppException('Không thể xuất kho cho đơn hàng đã hủy/hoàn trả.', 409);
            }
            if ($order['payment_method'] !== 'cod' && $order['payment_status'] !== 'paid') {
                throw new AppException('Đơn thanh toán online chưa được xác nhận thanh toán, không thể xuất kho.', 409);
            }

            $reservations = $this->inventory->listReservationsByOrder($orderId, true);
            if (empty($reservations)) {
                throw new AppException('Đơn hàng không có giữ chỗ tồn kho để xuất.', 409);
            }

            $consumedCount = 0;
            foreach ($reservations as $res) {
                if ($res['status'] !== 'active') {
                    continue; // BR-007: Only ACTIVE reservations can be consumed
                }
                $variantId = (int) $res['variant_id'];
                $qty = (int) $res['quantity'];
                $inv = $this->inventory->lockByVariantId($variantId);
                if (!$inv) {
                    throw new AppException("Không tìm thấy tồn kho cho biến thể #{$variantId}.", 500);
                }

                $beforeOnHand = (int) $inv['on_hand'];
                $beforeReserved = (int) $inv['reserved'];
                if ($beforeOnHand < $qty || $beforeReserved < $qty) {
                    throw new AppException("Dữ liệu tồn kho biến thể {$inv['sku']} không nhất quán để xuất kho.", 409);
                }

                $afterOnHand = $beforeOnHand - $qty;
                $afterReserved = $beforeReserved - $qty;

                $this->inventory->updateQuantities($variantId, $afterOnHand, $afterReserved);
                $this->inventory->updateReservationStatus((int) $res['id'], 'consumed');
                $this->inventory->addMovement([
                    'variant_id' => $variantId,
                    'movement_type' => 'export',
                    'quantity' => -$qty,
                    'reference_type' => 'order',
                    'reference_id' => $orderId,
                    'before_quantity' => $beforeOnHand,
                    'after_quantity' => $afterOnHand,
                    'note' => 'Xuất kho đơn hàng ' . $order['order_code'],
                    'created_by' => $actorId,
                ]);
                $consumedCount++;
            }

            if ($consumedCount === 0) {
                throw new AppException('Tồn kho đơn hàng đã được xuất hoặc giải phóng trước đó (BR-007).', 409);
            }

            $this->audit->log($actorId, 'inventory.export_order', 'order', $orderId, null, [
                'order_code' => $order['order_code'],
                'items_exported' => $consumedCount,
            ]);
        });
    }

    /**
     * Releases only ACTIVE reservations once. Never releases CONSUMED stock (BR-007 / TC-008).
     */
    public function releaseReservation(int $orderId, string $targetStatus = 'released', ?int $actorId = null): int
    {
        if (!in_array($targetStatus, ['released', 'expired'], true)) {
            throw new AppException('Trạng thái giải phóng không hợp lệ.', 422);
        }

        return Database::transaction(function () use ($orderId, $targetStatus): int {
            $reservations = $this->inventory->listReservationsByOrder($orderId, true);
            $released = 0;

            foreach ($reservations as $res) {
                if ($res['status'] === 'consumed') {
                    throw new AppException('Đơn hàng đã xuất kho thực tế, không thể giải phóng giữ chỗ (phải xử lý hoàn hàng).', 409);
                }
                if ($res['status'] !== 'active') {
                    continue; // Idempotent: already released/expired
                }

                $variantId = (int) $res['variant_id'];
                $qty = (int) $res['quantity'];
                $inv = $this->inventory->lockByVariantId($variantId);
                if ($inv) {
                    $newReserved = max(0, (int) $inv['reserved'] - $qty);
                    $this->inventory->updateQuantities($variantId, (int) $inv['on_hand'], $newReserved);
                }
                $this->inventory->updateReservationStatus((int) $res['id'], $targetStatus);
                $released++;
            }

            return $released;
        });
    }

    public function expireStaleReservations(): int
    {
        $orderIds = $this->inventory->findExpiredActiveReservations();
        $count = 0;
        foreach ($orderIds as $orderId) {
            Database::transaction(function () use ($orderId, &$count): void {
                $order = $this->orders->findById((int) $orderId, true);
                if (!$order || !in_array($order['order_status'], ['pending_payment', 'pending_confirmation'], true)) {
                    return;
                }
                $released = $this->releaseReservation((int) $orderId, 'expired');
                if ($released > 0) {
                    $oldStatus = $order['order_status'];
                    $this->orders->updateStatuses((int) $orderId, 'cancelled', 'failed');
                    $this->orders->addStatusHistory((int) $orderId, $oldStatus, 'cancelled', null, 'Hết thời hạn giữ hàng thanh toán (expired reservation)');
                    $count++;
                }
            });
        }
        return $count;
    }

    public function createPurchaseReceipt(string $supplierName, ?string $note, array $items, int $actorId): int
    {
        if (trim($supplierName) === '' || empty($items)) {
            throw new AppException('Vui lòng nhập nhà cung cấp và ít nhất 1 dòng sản phẩm.', 422);
        }

        $cleanItems = [];
        $total = 0.0;
        foreach ($items as $it) {
            $vid = (int) ($it['variant_id'] ?? 0);
            $qty = (int) ($it['quantity'] ?? 0);
            $cost = (float) ($it['unit_cost'] ?? -1);
            if ($vid <= 0 || $qty <= 0 || $cost < 0) {
                throw new AppException('Dữ liệu dòng nhập kho không hợp lệ.', 422);
            }
            $sub = round($qty * $cost, 2);
            $total += $sub;
            $cleanItems[] = ['variant_id' => $vid, 'quantity' => $qty, 'unit_cost' => $cost, 'subtotal' => $sub];
        }

        $code = 'PN-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $receiptId = $this->inventory->createPurchaseReceipt($code, trim($supplierName), $note, $total, $actorId, $cleanItems);
        $this->audit->log($actorId, 'purchase_receipt.create', 'purchase_receipt', $receiptId, null, [
            'receipt_code' => $code,
            'total_amount' => $total,
            'status' => 'draft',
        ]);
        return $receiptId;
    }

    public function confirmPurchaseReceipt(int $receiptId, int $actorId): void
    {
        Database::transaction(function () use ($receiptId, $actorId): void {
            $receipt = $this->inventory->findPurchaseReceipt($receiptId, true);
            if (!$receipt) {
                throw new AppException('Không tìm thấy phiếu nhập kho.', 404);
            }
            if ($receipt['status'] !== 'draft') {
                throw new AppException('Chỉ phiếu nhập trạng thái nháp (draft) mới được xác nhận.', 409);
            }

            $items = $receipt['items'];
            usort($items, static fn($a, $b) => (int) $a['variant_id'] <=> (int) $b['variant_id']);

            foreach ($items as $it) {
                $vid = (int) $it['variant_id'];
                $qty = (int) $it['quantity'];
                $inv = $this->inventory->lockByVariantId($vid);
                if (!$inv) {
                    throw new AppException("Không tìm thấy tồn kho biến thể #{$vid}.", 500);
                }
                $before = (int) $inv['on_hand'];
                $after = $before + $qty;
                $this->inventory->updateQuantities($vid, $after, (int) $inv['reserved']);
                $this->inventory->addMovement([
                    'variant_id' => $vid,
                    'movement_type' => 'import',
                    'quantity' => $qty,
                    'reference_type' => 'purchase_receipt',
                    'reference_id' => $receiptId,
                    'before_quantity' => $before,
                    'after_quantity' => $after,
                    'note' => 'Nhập kho từ phiếu ' . $receipt['receipt_code'],
                    'created_by' => $actorId,
                ]);
            }

            $this->inventory->markPurchaseReceiptConfirmed($receiptId, $actorId);
            $this->audit->log($actorId, 'purchase_receipt.confirm', 'purchase_receipt', $receiptId, ['status' => 'draft'], ['status' => 'confirmed']);
        });
    }

    public function cancelPurchaseReceipt(int $receiptId, int $actorId): void
    {
        Database::transaction(function () use ($receiptId, $actorId): void {
            $receipt = $this->inventory->findPurchaseReceipt($receiptId, true);
            if (!$receipt) {
                throw new AppException('Không tìm thấy phiếu nhập kho.', 404);
            }
            if ($receipt['status'] !== 'draft') {
                throw new AppException('Chỉ phiếu nhập nháp mới có thể hủy.', 409);
            }
            $this->inventory->markPurchaseReceiptCancelled($receiptId);
            $this->audit->log($actorId, 'purchase_receipt.cancel', 'purchase_receipt', $receiptId, ['status' => 'draft'], ['status' => 'cancelled']);
        });
    }

    public function adjustStock(int $variantId, int $delta, string $reason, int $actorId): array
    {
        $reason = trim($reason);
        if ($delta === 0 || $reason === '') {
            throw new AppException('Số lượng điều chỉnh phải khác 0 và phải có lý do rõ ràng.', 422);
        }

        return Database::transaction(function () use ($variantId, $delta, $reason, $actorId): array {
            $inv = $this->inventory->lockByVariantId($variantId);
            if (!$inv) {
                throw new AppException('Không tìm thấy tồn kho biến thể.', 404);
            }
            $before = (int) $inv['on_hand'];
            $reserved = (int) $inv['reserved'];
            $after = $before + $delta;

            if ($after < 0) {
                throw new AppException('Tồn kho thực tế sau điều chỉnh không được âm.', 409);
            }
            if ($after < $reserved) {
                throw new AppException("Không thể giảm tồn kho xuống {$after} vì đang có {$reserved} sản phẩm giữ chỗ (BR-005).", 409);
            }

            $this->inventory->updateQuantities($variantId, $after, $reserved);
            $movementId = $this->inventory->addMovement([
                'variant_id' => $variantId,
                'movement_type' => 'adjustment',
                'quantity' => $delta,
                'reference_type' => 'manual_adjustment',
                'reference_id' => $variantId,
                'before_quantity' => $before,
                'after_quantity' => $after,
                'note' => $reason,
                'created_by' => $actorId,
            ]);

            $this->audit->log($actorId, 'inventory.adjust', 'inventory', (int) $inv['id'], ['on_hand' => $before], ['on_hand' => $after, 'delta' => $delta, 'reason' => $reason]);

            return ['before' => $before, 'after' => $after, 'movement_id' => $movementId];
        });
    }

    public function restockFromReturn(int $variantId, int $qty, int $returnId, int $actorId): void
    {
        if ($qty <= 0) {
            return;
        }
        Database::transaction(function () use ($variantId, $qty, $returnId, $actorId): void {
            $inv = $this->inventory->lockByVariantId($variantId);
            if (!$inv) {
                throw new AppException('Không tìm thấy tồn kho biến thể.', 404);
            }
            $before = (int) $inv['on_hand'];
            $after = $before + $qty;
            $this->inventory->updateQuantities($variantId, $after, (int) $inv['reserved']);
            $this->inventory->addMovement([
                'variant_id' => $variantId,
                'movement_type' => 'return',
                'quantity' => $qty,
                'reference_type' => 'return_request',
                'reference_id' => $returnId,
                'before_quantity' => $before,
                'after_quantity' => $after,
                'note' => "Nhập lại kho từ yêu cầu đổi trả #{$returnId}",
                'created_by' => $actorId,
            ]);
        });
    }
}
