<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class LoyaltyRepository
{
    public function getOrCreateAccount(int $userId, bool $forUpdate = false): array
    {
        $pdo = Database::connection();
        $sql = "SELECT * FROM loyalty_accounts WHERE user_id = ? LIMIT 1" . ($forUpdate ? " FOR UPDATE" : "");
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $acc = $stmt->fetch();
        if ($acc) {
            return $acc;
        }
        $pdo->prepare("INSERT INTO loyalty_accounts (user_id, points_balance, tier) VALUES (?, 0, 'bronze')")->execute([$userId]);
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    public function updateBalanceAndTier(int $accountId, int $balance, string $tier): void
    {
        Database::connection()->prepare(
            "UPDATE loyalty_accounts SET points_balance = ?, tier = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?"
        )->execute([$balance, $tier, $accountId]);
    }

    public function addTransaction(int $accountId, ?int $orderId, int $points, string $type, string $description): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO loyalty_transactions (loyalty_account_id, order_id, points, transaction_type, description)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$accountId, $orderId, $points, $type, $description]);
        return (int) Database::connection()->lastInsertId();
    }

    public function listTransactions(int $accountId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT lt.*, o.order_code
             FROM loyalty_transactions lt
             LEFT JOIN orders o ON o.id = lt.order_id
             WHERE lt.loyalty_account_id = ?
             ORDER BY lt.id DESC"
        );
        $stmt->execute([$accountId]);
        return $stmt->fetchAll();
    }

    public function findEarnedByOrder(int $accountId, int $orderId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(SUM(points), 0) FROM loyalty_transactions
             WHERE loyalty_account_id = ? AND order_id = ? AND transaction_type = 'earn'"
        );
        $stmt->execute([$accountId, $orderId]);
        return (int) $stmt->fetchColumn();
    }

    public function findReversedByOrder(int $accountId, int $orderId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(SUM(ABS(points)), 0) FROM loyalty_transactions
             WHERE loyalty_account_id = ? AND order_id = ? AND transaction_type = 'reverse'"
        );
        $stmt->execute([$accountId, $orderId]);
        return (int) $stmt->fetchColumn();
    }
}
