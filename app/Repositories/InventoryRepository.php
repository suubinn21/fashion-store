<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class InventoryRepository
{
    public function listInventory(?string $q = null, bool $lowStockOnly = false): array
    {
        $where = ['1=1'];
        $params = [];
        if ($q !== null && trim($q) !== '') {
            $like = '%' . trim($q) . '%';
            $where[] = "(pv.sku LIKE ? OR p.name LIKE ?)";
            $params[] = $like;
            $params[] = $like;
        }
        if ($lowStockOnly) {
            $where[] = "(inv.on_hand - inv.reserved) <= inv.min_stock";
        }
        $whereSql = implode(' AND ', $where);
        $stmt = Database::connection()->prepare(
            "SELECT inv.*, (inv.on_hand - inv.reserved) AS available,
                    pv.sku, pv.price, pv.cost_price, p.id AS product_id, p.name AS product_name,
                    s.name AS size_name, cl.name AS color_name
             FROM inventory inv
             INNER JOIN product_variants pv ON pv.id = inv.variant_id
             INNER JOIN products p ON p.id = pv.product_id
             INNER JOIN sizes s ON s.id = pv.size_id
             INNER JOIN colors cl ON cl.id = pv.color_id
             WHERE {$whereSql}
             ORDER BY (inv.on_hand - inv.reserved) ASC, inv.variant_id ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function lockByVariantId(int $variantId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT inv.*, pv.sku, pv.status AS variant_status, p.name AS product_name, p.status AS product_status
             FROM inventory inv
             INNER JOIN product_variants pv ON pv.id = inv.variant_id
             INNER JOIN products p ON p.id = pv.product_id
             WHERE inv.variant_id = ?
             FOR UPDATE"
        );
        $stmt->execute([$variantId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateQuantities(int $variantId, int $onHand, int $reserved): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE inventory SET on_hand = ?, reserved = ?, updated_at = UTC_TIMESTAMP() WHERE variant_id = ?"
        );
        $stmt->execute([$onHand, $reserved, $variantId]);
    }

    public function addMovement(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO stock_movements (variant_id, movement_type, quantity, reference_type, reference_id, before_quantity, after_quantity, note, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int) $data['variant_id'],
            $data['movement_type'],
            (int) $data['quantity'],
            $data['reference_type'],
            (int) $data['reference_id'],
            (int) $data['before_quantity'],
            (int) $data['after_quantity'],
            $data['note'] ?? null,
            (int) $data['created_by'],
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function listMovements(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        return Database::connection()->query(
            "SELECT sm.*, pv.sku, p.name AS product_name, u.full_name AS actor_name
             FROM stock_movements sm
             INNER JOIN product_variants pv ON pv.id = sm.variant_id
             INNER JOIN products p ON p.id = pv.product_id
             INNER JOIN users u ON u.id = sm.created_by
             ORDER BY sm.id DESC
             LIMIT {$limit}"
        )->fetchAll();
    }

    public function listReservationsByOrder(int $orderId, bool $forUpdate = false): array
    {
        $sql = "SELECT * FROM stock_reservations WHERE order_id = ? ORDER BY variant_id ASC";
        if ($forUpdate) {
            $sql .= " FOR UPDATE";
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function createReservation(int $orderId, int $variantId, int $quantity, string $expiresAt): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO stock_reservations (order_id, variant_id, quantity, status, expires_at)
             VALUES (?, ?, ?, 'active', ?)"
        );
        $stmt->execute([$orderId, $variantId, $quantity, $expiresAt]);
    }

    public function updateReservationStatus(int $id, string $status): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE stock_reservations SET status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?"
        );
        $stmt->execute([$status, $id]);
    }

    public function findExpiredActiveReservations(): array
    {
        return Database::connection()->query(
            "SELECT DISTINCT sr.order_id
             FROM stock_reservations sr
             INNER JOIN orders o ON o.id = sr.order_id
             WHERE sr.status = 'active'
               AND sr.expires_at <= UTC_TIMESTAMP()
               AND o.payment_status IN ('unpaid', 'pending')
               AND o.order_status IN ('pending_payment', 'pending_confirmation')"
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function listPurchaseReceipts(): array
    {
        return Database::connection()->query(
            "SELECT pr.*, u.full_name AS creator_name, uc.full_name AS confirmer_name,
                    (SELECT COUNT(*) FROM purchase_receipt_items pri WHERE pri.receipt_id = pr.id) AS item_count
             FROM purchase_receipts pr
             INNER JOIN users u ON u.id = pr.created_by
             LEFT JOIN users uc ON uc.id = pr.confirmed_by
             ORDER BY pr.id DESC"
        )->fetchAll();
    }

    public function findPurchaseReceipt(int $id, bool $forUpdate = false): ?array
    {
        $sql = "SELECT * FROM purchase_receipts WHERE id = ? LIMIT 1" . ($forUpdate ? " FOR UPDATE" : "");
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$id]);
        $receipt = $stmt->fetch();
        if (!$receipt) {
            return null;
        }
        $itemStmt = Database::connection()->prepare(
            "SELECT pri.*, pv.sku, p.name AS product_name, s.name AS size_name, cl.name AS color_name
             FROM purchase_receipt_items pri
             INNER JOIN product_variants pv ON pv.id = pri.variant_id
             INNER JOIN products p ON p.id = pv.product_id
             INNER JOIN sizes s ON s.id = pv.size_id
             INNER JOIN colors cl ON cl.id = pv.color_id
             WHERE pri.receipt_id = ?"
        );
        $itemStmt->execute([$id]);
        $receipt['items'] = $itemStmt->fetchAll();
        return $receipt;
    }

    public function createPurchaseReceipt(string $code, string $supplier, ?string $note, float $totalAmount, int $createdBy, array $items): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO purchase_receipts (receipt_code, supplier_name, note, total_amount, status, created_by)
             VALUES (?, ?, ?, ?, 'draft', ?)"
        );
        $stmt->execute([$code, $supplier, $note, $totalAmount, $createdBy]);
        $receiptId = (int) $pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            "INSERT INTO purchase_receipt_items (receipt_id, variant_id, quantity, unit_cost, subtotal) VALUES (?, ?, ?, ?, ?)"
        );
        foreach ($items as $it) {
            $itemStmt->execute([$receiptId, (int) $it['variant_id'], (int) $it['quantity'], (float) $it['unit_cost'], (float) $it['subtotal']]);
        }
        return $receiptId;
    }

    public function markPurchaseReceiptConfirmed(int $id, int $confirmedBy): void
    {
        Database::connection()->prepare(
            "UPDATE purchase_receipts SET status = 'confirmed', confirmed_by = ?, confirmed_at = UTC_TIMESTAMP() WHERE id = ?"
        )->execute([$confirmedBy, $id]);
    }

    public function markPurchaseReceiptCancelled(int $id): void
    {
        Database::connection()->prepare("UPDATE purchase_receipts SET status = 'cancelled' WHERE id = ?")->execute([$id]);
    }
}
