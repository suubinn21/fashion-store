<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class OrderRepository
{
    public function findByIdempotencyKey(string $key): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM orders WHERE idempotency_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByCode(string $orderCode, bool $forUpdate = false): ?array
    {
        $sql = "SELECT o.*, u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id
                WHERE o.order_code = ? LIMIT 1" . ($forUpdate ? " FOR UPDATE" : "");
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$orderCode]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        return $this->hydrateOrder($order);
    }

    public function findById(int $id, bool $forUpdate = false): ?array
    {
        $sql = "SELECT o.*, u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id
                WHERE o.id = ? LIMIT 1" . ($forUpdate ? " FOR UPDATE" : "");
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        return $order ? $this->hydrateOrder($order) : null;
    }

    private function hydrateOrder(array $order): array
    {
        $pdo = Database::connection();
        $oid = (int) $order['id'];

        $itemStmt = $pdo->prepare(
            "SELECT oi.*,
                    COALESCE((SELECT pi.image_path FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1), '/assets/images/prod_boxy_tee.jpg') AS image_path
             FROM order_items oi
             WHERE oi.order_id = ?
             ORDER BY oi.id ASC"
        );
        $itemStmt->execute([$oid]);
        $items = $itemStmt->fetchAll();

        foreach ($items as &$item) {
            $tStmt = $pdo->prepare("SELECT * FROM order_item_taxes WHERE order_item_id = ?");
            $tStmt->execute([(int) $item['id']]);
            $item['taxes'] = $tStmt->fetchAll();
        }
        $order['items'] = $items;

        $hStmt = $pdo->prepare(
            "SELECT osh.*, u.full_name AS changed_by_name
             FROM order_status_history osh
             LEFT JOIN users u ON u.id = osh.changed_by
             WHERE osh.order_id = ?
             ORDER BY osh.id ASC"
        );
        $hStmt->execute([$oid]);
        $order['history'] = $hStmt->fetchAll();

        $pStmt = $pdo->prepare(
            "SELECT p.*, pm.name AS method_name, pm.code AS method_code
             FROM payments p
             INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
             WHERE p.order_id = ?
             ORDER BY p.id DESC LIMIT 1"
        );
        $pStmt->execute([$oid]);
        $order['payment'] = $pStmt->fetch() ?: null;

        $sStmt = $pdo->prepare(
            "SELECT s.* FROM shipments s WHERE s.order_id = ? ORDER BY s.id DESC LIMIT 1"
        );
        $sStmt->execute([$oid]);
        $shipment = $sStmt->fetch();
        if ($shipment) {
            $seStmt = $pdo->prepare("SELECT * FROM shipment_events WHERE shipment_id = ? ORDER BY event_time DESC, id DESC");
            $seStmt->execute([(int) $shipment['id']]);
            $shipment['events'] = $seStmt->fetchAll();
        }
        $order['shipment'] = $shipment ?: null;

        $rStmt = $pdo->prepare("SELECT * FROM stock_reservations WHERE order_id = ? ORDER BY id ASC");
        $rStmt->execute([$oid]);
        $order['reservations'] = $rStmt->fetchAll();

        return $order;
    }

    public function listByUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT o.*, (SELECT SUM(oi.quantity) FROM order_items oi WHERE oi.order_id = o.id) AS total_items
             FROM orders o
             WHERE o.user_id = ?
             ORDER BY o.id DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function listAll(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['order_status'])) {
            $where[] = "o.order_status = ?";
            $params[] = $filters['order_status'];
        }
        if (!empty($filters['payment_status'])) {
            $where[] = "o.payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $where[] = "(o.order_code LIKE ? OR o.recipient_name LIKE ? OR o.recipient_phone LIKE ? OR u.email LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $whereSql = implode(' AND ', $where);
        $stmt = Database::connection()->prepare(
            "SELECT o.*, u.full_name AS customer_name, u.email AS customer_email,
                    (SELECT SUM(oi.quantity) FROM order_items oi WHERE oi.order_id = o.id) AS total_items
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             WHERE {$whereSql}
             ORDER BY o.id DESC
             LIMIT 200"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function createOrder(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO orders (
                order_code, user_id, idempotency_key, recipient_name, recipient_phone, shipping_address,
                shipping_provider_code, subtotal, discount_amount, loyalty_discount_amount, shipping_fee,
                tax_amount, total_amount, coupon_code, loyalty_points_used, payment_method, payment_status,
                order_status, note, expires_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['order_code'],
            (int) $data['user_id'],
            $data['idempotency_key'] ?? null,
            $data['recipient_name'],
            $data['recipient_phone'],
            $data['shipping_address'],
            $data['shipping_provider_code'] ?? null,
            (float) $data['subtotal'],
            (float) ($data['discount_amount'] ?? 0),
            (float) ($data['loyalty_discount_amount'] ?? 0),
            (float) ($data['shipping_fee'] ?? 0),
            (float) ($data['tax_amount'] ?? 0),
            (float) $data['total_amount'],
            $data['coupon_code'] ?? null,
            (int) ($data['loyalty_points_used'] ?? 0),
            $data['payment_method'],
            $data['payment_status'],
            $data['order_status'],
            $data['note'] ?? null,
            $data['expires_at'] ?? null,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function createOrderItem(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO order_items (
                order_id, variant_id, product_id, product_name, sku, size_name, color_name,
                quantity, unit_price, discount_amount, tax_amount, total_price
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int) $data['order_id'],
            (int) $data['variant_id'],
            (int) $data['product_id'],
            $data['product_name'],
            $data['sku'],
            $data['size_name'],
            $data['color_name'],
            (int) $data['quantity'],
            (float) $data['unit_price'],
            (float) ($data['discount_amount'] ?? 0),
            (float) ($data['tax_amount'] ?? 0),
            (float) $data['total_price'],
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function createOrderItemTax(array $data): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO order_item_taxes (
                order_item_id, tax_rate_id, tax_name_snapshot, rate_snapshot, is_inclusive_snapshot,
                taxable_amount, tax_amount, gross_amount
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int) $data['order_item_id'],
            $data['tax_rate_id'] !== null ? (int) $data['tax_rate_id'] : null,
            $data['tax_name_snapshot'],
            (float) $data['rate_snapshot'],
            (int) $data['is_inclusive_snapshot'],
            (float) $data['taxable_amount'],
            (float) $data['tax_amount'],
            (float) $data['gross_amount'],
        ]);
    }

    public function addStatusHistory(int $orderId, ?string $oldStatus, string $newStatus, ?int $changedBy, ?string $note = null): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$orderId, $oldStatus, $newStatus, $changedBy, $note]);
    }

    public function updateStatuses(int $orderId, ?string $orderStatus, ?string $paymentStatus = null): void
    {
        if ($orderStatus !== null && $paymentStatus !== null) {
            Database::connection()->prepare("UPDATE orders SET order_status = ?, payment_status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?")
                ->execute([$orderStatus, $paymentStatus, $orderId]);
        } elseif ($orderStatus !== null) {
            Database::connection()->prepare("UPDATE orders SET order_status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?")
                ->execute([$orderStatus, $orderId]);
        } elseif ($paymentStatus !== null) {
            Database::connection()->prepare("UPDATE orders SET payment_status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?")
                ->execute([$paymentStatus, $orderId]);
        }
    }
}
