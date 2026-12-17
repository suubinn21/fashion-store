<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDOException;

class PaymentRepository
{
    public function listActiveMethods(): array
    {
        return Database::connection()->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
    }

    public function findMethodByCode(string $code): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM payment_methods WHERE code = ? LIMIT 1");
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createPayment(int $orderId, int $methodId, float $amount, string $reference): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO payments (order_id, payment_method_id, amount, status, transaction_reference)
             VALUES (?, ?, ?, 'pending', ?)"
        );
        $stmt->execute([$orderId, $methodId, $amount, $reference]);
        return (int) Database::connection()->lastInsertId();
    }

    public function findByOrderIdForUpdate(int $orderId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT p.*, pm.code AS method_code, pm.provider
             FROM payments p
             INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
             WHERE p.order_id = ?
             ORDER BY p.id DESC LIMIT 1
             FOR UPDATE"
        );
        $stmt->execute([$orderId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByIdForUpdate(int $paymentId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT p.*, pm.code AS method_code, pm.provider
             FROM payments p
             INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
             WHERE p.id = ? LIMIT 1
             FOR UPDATE"
        );
        $stmt->execute([$paymentId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updatePaymentStatus(int $paymentId, string $status, ?string $paidAt = null): void
    {
        if ($paidAt !== null) {
            Database::connection()->prepare("UPDATE payments SET status = ?, paid_at = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?")
                ->execute([$status, $paidAt, $paymentId]);
        } else {
            Database::connection()->prepare("UPDATE payments SET status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?")
                ->execute([$status, $paymentId]);
        }
    }

    public function createTransaction(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO payment_transactions (payment_id, provider, provider_transaction_id, transaction_code, amount, transaction_type, status, response_code, response_data)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int) $data['payment_id'],
            $data['provider'] ?? null,
            $data['provider_transaction_id'] ?? null,
            $data['transaction_code'],
            (float) $data['amount'],
            $data['transaction_type'],
            $data['status'],
            $data['response_code'] ?? null,
            isset($data['response_data']) ? json_encode($data['response_data'], JSON_UNESCAPED_UNICODE) : null,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function recordWebhookEventOnce(string $provider, string $eventId, array $payload): bool
    {
        try {
            $stmt = Database::connection()->prepare(
                "INSERT INTO webhook_events (provider, event_id, payload, status, received_at, processed_at)
                 VALUES (?, ?, ?, 'processed', UTC_TIMESTAMP(), UTC_TIMESTAMP())"
            );
            $stmt->execute([$provider, $eventId, json_encode($payload, JSON_UNESCAPED_UNICODE)]);
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false; // Duplicate idempotent event
            }
            throw $e;
        }
    }

    public function listPayments(?string $status = null): array
    {
        $where = '1=1';
        $params = [];
        if ($status !== null && $status !== '') {
            $where = 'p.status = ?';
            $params[] = $status;
        }
        $stmt = Database::connection()->prepare(
            "SELECT p.*, o.order_code, o.order_status, o.total_amount AS order_total,
                    u.full_name AS customer_name, pm.name AS method_name, pm.code AS method_code
             FROM payments p
             INNER JOIN orders o ON o.id = p.order_id
             INNER JOIN users u ON u.id = o.user_id
             INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
             WHERE {$where}
             ORDER BY p.id DESC
             LIMIT 200"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listTransactionsForPayment(int $paymentId): array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM payment_transactions WHERE payment_id = ? ORDER BY id DESC");
        $stmt->execute([$paymentId]);
        return $stmt->fetchAll();
    }
}
