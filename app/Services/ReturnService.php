<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\ReturnRepository;
use App\Repositories\SystemRepository;

class ReturnService
{
    private ReturnRepository $returns;
    private OrderRepository $orders;
    private PaymentRepository $payments;
    private InventoryService $inventory;
    private PaymentService $paymentService;
    private LoyaltyService $loyalty;
    private SystemRepository $system;
    private AuditService $audit;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->returns = new ReturnRepository();
        $this->orders = new OrderRepository();
        $this->payments = new PaymentRepository();
        $this->inventory = new InventoryService();
        $this->paymentService = new PaymentService();
        $this->loyalty = new LoyaltyService();
        $this->system = new SystemRepository();
        $this->audit = new AuditService();
        $this->notifications = new NotificationService();
    }

    public function createReturnRequest(int $userId, string $orderCode, string $reason, array $items): int
    {
        $reason = trim($reason);
        if ($reason === '' || empty($items)) {
            throw new AppException('Vui lòng nhập lý do đổi trả và chọn sản phẩm.', 422);
        }

        return Database::transaction(function () use ($userId, $orderCode, $reason, $items): int {
            $order = $this->orders->findByCode($orderCode, true);
            if (!$order || (int) $order['user_id'] !== $userId) {
                throw new AppException('Không tìm thấy đơn hàng.', 404);
            }
            if (!in_array($order['order_status'], ['delivered', 'completed'], true)) {
                throw new AppException('Chỉ đơn hàng đã giao mới được tạo yêu cầu đổi trả.', 409);
            }

            $windowDays = (int) $this->system->getSetting('return_window_days', '7');
            $orderDate = strtotime((string) $order['created_at']);
            if ($orderDate !== false && (time() - $orderDate) > ($windowDays * 86400 + 86400 * 7)) {
                // Allow window check based on delivered date if available
                $deliveredAt = $order['shipment']['delivered_at'] ?? $order['updated_at'] ?? $order['created_at'];
                if (strtotime((string) $deliveredAt) < time() - ($windowDays * 86400)) {
                    throw new AppException("Đã quá thời hạn {$windowDays} ngày yêu cầu đổi trả.", 422);
                }
            }

            $orderItemsById = [];
            foreach ($order['items'] as $oi) {
                $orderItemsById[(int) $oi['id']] = $oi;
            }

            $cleanItems = [];
            foreach ($items as $it) {
                $oiId = (int) ($it['order_item_id'] ?? 0);
                $qty = (int) ($it['quantity'] ?? 0);
                if (!isset($orderItemsById[$oiId]) || $qty <= 0) {
                    throw new AppException('Dòng sản phẩm đổi trả không hợp lệ.', 422);
                }
                $orderedQty = (int) $orderItemsById[$oiId]['quantity'];
                $already = $this->returns->alreadyRequestedQtyForOrderItem($oiId);
                if ($already + $qty > $orderedQty) {
                    throw new AppException('Số lượng yêu cầu đổi trả vượt quá số lượng đã mua.', 422);
                }
                $cleanItems[] = [
                    'order_item_id' => $oiId,
                    'quantity' => $qty,
                    'condition' => $it['condition'] ?? 'unopened_or_tagged',
                ];
            }

            $code = 'RET-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $reqId = $this->returns->createRequest((int) $order['id'], $userId, $code, $reason, $cleanItems);
            $this->notifications->notifyAdmins('return_new', "Yêu cầu đổi trả mới {$code}", "Đơn {$order['order_code']} — {$reason}");
            $this->audit->log($userId, 'return.create', 'return_request', $reqId, null, ['request_code' => $code, 'order_code' => $orderCode]);

            return $reqId;
        });
    }

    public function staffInspect(int $returnId, array $itemUpdates, string $staffNote, int $actorId): void
    {
        Database::transaction(function () use ($returnId, $itemUpdates, $staffNote, $actorId): void {
            $req = $this->returns->findById($returnId, true);
            if (!$req) {
                throw new AppException('Không tìm thấy yêu cầu đổi trả.', 404);
            }
            if (!in_array($req['status'], ['pending', 'received', 'inspecting'], true)) {
                throw new AppException('Yêu cầu đổi trả không ở trạng thái chờ kiểm tra.', 409);
            }
            foreach ($itemUpdates as $returnItemId => $upd) {
                $condition = trim((string) ($upd['condition'] ?? 'good'));
                $resolution = trim((string) ($upd['resolution'] ?? 'restock'));
                if (!in_array($resolution, ['restock', 'damaged', 'exchange', 'reject'], true)) {
                    $resolution = 'restock';
                }
                $this->returns->updateItemInspection((int) $returnItemId, $condition, $resolution);
            }
            $this->returns->updateRequestStatus($returnId, 'inspecting', $actorId, $staffNote);
            $this->audit->log($actorId, 'return.inspect', 'return_request', $returnId, ['status' => $req['status']], ['status' => 'inspecting', 'note' => $staffNote]);
        });
    }

    public function approveOrReject(int $returnId, string $decision, ?string $note, int $actorId, array $itemResolutions = []): void
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new AppException('Quyết định duyệt đổi trả không hợp lệ.', 422);
        }

        Database::transaction(function () use ($returnId, $decision, $note, $actorId, $itemResolutions): void {
            $req = $this->returns->findById($returnId, true);
            if (!$req) {
                throw new AppException('Không tìm thấy yêu cầu đổi trả.', 404);
            }
            if (!in_array($req['status'], ['pending', 'received', 'inspecting'], true)) {
                throw new AppException('Yêu cầu đổi trả đã được xử lý trước đó.', 409);
            }

            if ($decision === 'approved') {
                foreach ($req['items'] as $item) {
                    $riId = (int) $item['id'];
                    $res = $itemResolutions[$riId] ?? ($item['resolution'] !== 'pending' ? $item['resolution'] : 'restock');
                    $cond = $item['condition'] ?? 'checked_ok';
                    $this->returns->updateItemInspection($riId, $cond, $res);

                    if ($res === 'restock') {
                        $this->inventory->restockFromReturn((int) $item['variant_id'], (int) $item['quantity'], $returnId, $actorId);
                    }
                }
            }

            $this->returns->updateRequestStatus($returnId, $decision, $actorId, $note);
            $this->audit->log($actorId, 'return.' . $decision, 'return_request', $returnId, ['status' => $req['status']], ['status' => $decision, 'note' => $note]);
            $this->notifications->notifyUser((int) $req['user_id'], 'return_status', "Cập nhật yêu cầu {$req['request_code']}", "Trạng thái: {$decision}");
        });
    }

    public function approveRefund(int $returnId, float $amount, ?string $idempotencyKey, ?string $note, int $actorId): array
    {
        if ($amount <= 0) {
            throw new AppException('Số tiền hoàn phải lớn hơn 0.', 422);
        }
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = $this->returns->findRefundByIdempotencyKey($idempotencyKey);
            if ($existing) {
                return $existing;
            }
        }

        return Database::transaction(function () use ($returnId, $amount, $idempotencyKey, $note, $actorId): array {
            $req = $this->returns->findById($returnId, true);
            if (!$req) {
                throw new AppException('Không tìm thấy yêu cầu đổi trả.', 404);
            }
            if ($req['status'] !== 'approved') {
                throw new AppException('Chỉ yêu cầu đổi trả đã được phê duyệt mới được hoàn tiền.', 409);
            }

            $payment = $this->payments->findByOrderIdForUpdate((int) $req['order_id']);
            if (!$payment || !in_array($payment['status'], ['paid', 'partial_refund'], true)) {
                throw new AppException('Đơn hàng chưa có giao dịch đã thanh toán để hoàn tiền.', 409);
            }

            $alreadyRefunded = $this->returns->totalRefundedForPayment((int) $payment['id']);
            $maxRefundable = round((float) $payment['amount'] - $alreadyRefunded, 2);
            if ($amount > $maxRefundable + 0.01) {
                throw new AppException('Số tiền hoàn vượt quá số tiền có thể hoàn (' . vnd($maxRefundable) . ').', 422);
            }

            $refundCode = 'REF-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $adapter = $this->paymentService->adapter($payment['method_code']);
            $providerResp = $adapter->refund($payment, ['refund_code' => $refundCode, 'amount' => $amount]);
            if (empty($providerResp['success'])) {
                throw new AppException('Nhà cung cấp thanh toán từ chối hoàn tiền.', 502);
            }

            $refundId = $this->returns->createRefund([
                'return_request_id' => $returnId,
                'payment_id' => (int) $payment['id'],
                'refund_code' => $refundCode,
                'idempotency_key' => $idempotencyKey,
                'amount' => $amount,
                'status' => 'completed',
                'note' => $note,
                'approved_by' => $actorId,
            ]);

            $newTotalRefunded = $alreadyRefunded + $amount;
            $newPayStatus = ($newTotalRefunded + 0.01 >= (float) $payment['amount']) ? 'refunded' : 'partial_refund';
            $this->payments->updatePaymentStatus((int) $payment['id'], $newPayStatus);
            $this->orders->updateStatuses((int) $req['order_id'], $newPayStatus === 'refunded' ? 'returned' : null, $newPayStatus);
            $this->returns->updateRequestStatus($returnId, 'refunded', $actorId, $note);

            $this->payments->createTransaction([
                'payment_id' => (int) $payment['id'],
                'provider' => $payment['provider'] ?? $payment['method_code'],
                'provider_transaction_id' => $providerResp['provider_refund_id'] ?? $refundCode,
                'transaction_code' => 'TX-' . $refundCode,
                'amount' => -$amount,
                'transaction_type' => 'refund',
                'status' => 'success',
                'response_code' => 'REFUND_OK',
                'response_data' => $providerResp,
            ]);

            $ratio = (float) $payment['amount'] > 0 ? ($amount / (float) $payment['amount']) : 1.0;
            $this->loyalty->reverseEarnedForOrder((int) $req['user_id'], (int) $req['order_id'], $req['order_code'], $ratio);

            $this->audit->log($actorId, 'refund.approve', 'refund', $refundId, ['payment_status' => $payment['status']], [
                'refund_code' => $refundCode,
                'amount' => $amount,
                'new_payment_status' => $newPayStatus,
            ]);

            $this->notifications->notifyUser((int) $req['user_id'], 'refund_completed', "Đã hoàn tiền {$refundCode}", 'Số tiền: ' . vnd($amount));

            return ['id' => $refundId, 'refund_code' => $refundCode, 'amount' => $amount, 'status' => 'completed'];
        });
    }
}
