<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class CouponRepository
{
    public function listAll(): array
    {
        return Database::connection()->query(
            "SELECT c.*, (SELECT COUNT(*) FROM coupon_usages cu WHERE cu.coupon_id = c.id AND cu.status = 'applied') AS used_count
             FROM coupons c
             ORDER BY c.id DESC"
        )->fetchAll();
    }

    public function findByCode(string $code, bool $forUpdate = false): ?array
    {
        $sql = "SELECT * FROM coupons WHERE UPPER(code) = UPPER(?) LIMIT 1" . ($forUpdate ? " FOR UPDATE" : "");
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([trim($code)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countTotalUsages(int $couponId): int
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM coupon_usages WHERE coupon_id = ? AND status = 'applied'");
        $stmt->execute([$couponId]);
        return (int) $stmt->fetchColumn();
    }

    public function countUserUsages(int $couponId, int $userId): int
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM coupon_usages WHERE coupon_id = ? AND user_id = ? AND status = 'applied'");
        $stmt->execute([$couponId, $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function recordUsage(int $couponId, int $userId, int $orderId, float $discountAmount): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO coupon_usages (coupon_id, user_id, order_id, discount_amount, status) VALUES (?, ?, ?, ?, 'applied')"
        );
        $stmt->execute([$couponId, $userId, $orderId, $discountAmount]);
    }

    public function releaseUsageByOrder(int $orderId): void
    {
        Database::connection()->prepare("UPDATE coupon_usages SET status = 'released' WHERE order_id = ?")->execute([$orderId]);
    }

    public function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO coupons (code, name, discount_type, discount_value, max_discount, min_order_value, usage_limit, per_user_limit, start_at, end_at, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            strtoupper(trim($data['code'])),
            $data['name'] ?? '',
            $data['discount_type'],
            (float) $data['discount_value'],
            $data['max_discount'] !== '' && $data['max_discount'] !== null ? (float) $data['max_discount'] : null,
            (float) ($data['min_order_value'] ?? 0),
            $data['usage_limit'] !== '' && $data['usage_limit'] !== null ? (int) $data['usage_limit'] : null,
            $data['per_user_limit'] !== '' && $data['per_user_limit'] !== null ? (int) $data['per_user_limit'] : null,
            $data['start_at'],
            $data['end_at'],
            isset($data['status']) ? (int) $data['status'] : 1,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function toggleStatus(int $id): void
    {
        Database::connection()->prepare("UPDATE coupons SET status = 1 - status WHERE id = ?")->execute([$id]);
    }
}
