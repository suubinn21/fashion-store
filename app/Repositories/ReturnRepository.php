<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class ReturnRepository
{
    public function createRequest(int $orderId, int $userId, string $requestCode, string $reason, array $items): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO return_requests (order_id, user_id, request_code, reason, status)
             VALUES (?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([$orderId, $userId, $requestCode, $reason]);
        $reqId = (int) $pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            "INSERT INTO return_items (return_request_id, order_item_id, quantity, `condition`, resolution)
             VALUES (?, ?, ?, ?, 'pending')"
        );
        foreach ($items as $it) {
            $itemStmt->execute([$reqId, (int) $it['order_item_id'], (int) $it['quantity'], $it['condition'] ?? null]);
        }
        return $reqId;
    }

    public function findById(int $id, bool $forUpdate = false): ?array
    {
        $sql = "SELECT rr.*, o.order_code, o.payment_method, o.payment_status, o.total_amount AS order_total,
                       u.full_name AS customer_name, u.email AS customer_email,
                       ur.full_name AS reviewer_name
                FROM return_requests rr
                INNER JOIN orders o ON o.id = rr.order_id
                INNER JOIN users u ON u.id = rr.user_id
                LEFT JOIN users ur ON ur.id = rr.reviewed_by
                WHERE rr.id = ? LIMIT 1" . ($forUpdate ? " FOR UPDATE" : "");
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$id]);
        $req = $stmt->fetch();
        if (!$req) {
            return null;
        }
        $iStmt = Database::connection()->prepare(
            "SELECT ri.*, oi.variant_id, oi.product_name, oi.sku, oi.size_name, oi.color_name, oi.unit_price, oi.quantity AS ordered_quantity
             FROM return_items ri
             INNER JOIN order_items oi ON oi.id = ri.order_item_id
             WHERE ri.return_request_id = ?"
        );
        $iStmt->execute([$id]);
        $req['items'] = $iStmt->fetchAll();

        $rStmt = Database::connection()->prepare(
            "SELECT rf.*, ua.full_name AS approver_name
             FROM refunds rf
             LEFT JOIN users ua ON ua.id = rf.approved_by
             WHERE rf.return_request_id = ?
             ORDER BY rf.id DESC"
        );
        $rStmt->execute([$id]);
        $req['refunds'] = $rStmt->fetchAll();

        return $req;
    }

    public function listAll(?int $userId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($userId !== null) {
            $where = 'rr.user_id = ?';
            $params[] = $userId;
        }
        $stmt = Database::connection()->prepare(
            "SELECT rr.*, o.order_code, u.full_name AS customer_name,
                    (SELECT SUM(ri.quantity) FROM return_items ri WHERE ri.return_request_id = rr.id) AS total_items,
                    (SELECT rf.status FROM refunds rf WHERE rf.return_request_id = rr.id ORDER BY rf.id DESC LIMIT 1) AS refund_status,
                    (SELECT rf.amount FROM refunds rf WHERE rf.return_request_id = rr.id ORDER BY rf.id DESC LIMIT 1) AS refund_amount
             FROM return_requests rr
             INNER JOIN orders o ON o.id = rr.order_id
             INNER JOIN users u ON u.id = rr.user_id
             WHERE {$where}
             ORDER BY rr.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function alreadyRequestedQtyForOrderItem(int $orderItemId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(SUM(ri.quantity), 0)
             FROM return_items ri
             INNER JOIN return_requests rr ON rr.id = ri.return_request_id
             WHERE ri.order_item_id = ? AND rr.status != 'rejected'"
        );
        $stmt->execute([$orderItemId]);
        return (int) $stmt->fetchColumn();
    }

    public function updateItemInspection(int $returnItemId, string $condition, string $resolution): void
    {
        Database::connection()->prepare("UPDATE return_items SET `condition` = ?, resolution = ? WHERE id = ?")
            ->execute([$condition, $resolution, $returnItemId]);
    }

    public function updateRequestStatus(int $id, string $status, ?int $reviewedBy, ?string $staffNote = null): void
    {
        Database::connection()->prepare(
            "UPDATE return_requests
             SET status = ?, reviewed_by = COALESCE(?, reviewed_by), reviewed_at = UTC_TIMESTAMP(),
                 staff_note = COALESCE(?, staff_note), updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        )->execute([$status, $reviewedBy, $staffNote, $id]);
    }

    public function findRefundByIdempotencyKey(string $key): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM refunds WHERE idempotency_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function totalRefundedForPayment(int $paymentId): float
    {
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM refunds WHERE payment_id = ? AND status = 'completed'"
        );
        $stmt->execute([$paymentId]);
        return (float) $stmt->fetchColumn();
    }

    public function createRefund(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO refunds (return_request_id, payment_id, refund_code, idempotency_key, amount, status, note, approved_by, refunded_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int) $data['return_request_id'],
            (int) $data['payment_id'],
            $data['refund_code'],
            $data['idempotency_key'] ?? null,
            (float) $data['amount'],
            $data['status'],
            $data['note'] ?? null,
            (int) $data['approved_by'],
            $data['status'] === 'completed' ? gmdate('Y-m-d H:i:s') : null,
        ]);
        return (int) Database::connection()->lastInsertId();
    }
}
