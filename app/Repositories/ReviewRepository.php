<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class ReviewRepository
{
    public function listByProduct(int $productId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT r.*, u.full_name AS author_name, oi.size_name, oi.color_name
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             INNER JOIN order_items oi ON oi.id = r.order_item_id
             WHERE r.product_id = ? AND r.status = 'approved'
             ORDER BY r.id DESC"
        );
        $stmt->execute([$productId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $imgStmt = Database::connection()->prepare("SELECT image_path FROM review_images WHERE review_id = ?");
            $imgStmt->execute([(int) $row['id']]);
            $row['images'] = $imgStmt->fetchAll(\PDO::FETCH_COLUMN);
        }
        return $rows;
    }

    public function findEligibleOrderItem(int $userId, int $productId, ?int $orderItemId = null): ?array
    {
        $sql = "SELECT oi.*, o.order_code, o.order_status
                FROM order_items oi
                INNER JOIN orders o ON o.id = oi.order_id
                LEFT JOIN reviews r ON r.order_item_id = oi.id
                WHERE o.user_id = ?
                  AND oi.product_id = ?
                  AND o.order_status IN ('delivered', 'completed')
                  AND r.id IS NULL";
        $params = [$userId, $productId];
        if ($orderItemId !== null) {
            $sql .= " AND oi.id = ?";
            $params[] = $orderItemId;
        }
        $sql .= " ORDER BY oi.id DESC LIMIT 1";

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findOrderItemByIdForUser(int $orderItemId, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT oi.*, o.user_id, o.order_status
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             WHERE oi.id = ? AND o.user_id = ? LIMIT 1"
        );
        $stmt->execute([$orderItemId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function hasReviewForOrderItem(int $orderItemId): bool
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM reviews WHERE order_item_id = ?");
        $stmt->execute([$orderItemId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(int $userId, int $productId, int $orderItemId, int $rating, string $content, array $imagePaths = []): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO reviews (user_id, product_id, order_item_id, rating, content, status)
             VALUES (?, ?, ?, ?, ?, 'approved')"
        );
        $stmt->execute([$userId, $productId, $orderItemId, $rating, $content]);
        $reviewId = (int) $pdo->lastInsertId();

        if (!empty($imagePaths)) {
            $imgStmt = $pdo->prepare("INSERT INTO review_images (review_id, image_path) VALUES (?, ?)");
            foreach ($imagePaths as $path) {
                $imgStmt->execute([$reviewId, $path]);
            }
        }
        return $reviewId;
    }
}
