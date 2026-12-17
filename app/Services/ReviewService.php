<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Repositories\ReviewRepository;

class ReviewService
{
    private ReviewRepository $reviews;

    public function __construct()
    {
        $this->reviews = new ReviewRepository();
    }

    public function submitReview(int $userId, int $productId, ?int $orderItemId, int $rating, string $content, array $imagePaths = []): int
    {
        if ($rating < 1 || $rating > 5) {
            throw new AppException('Điểm đánh giá phải từ 1 đến 5 sao.', 422);
        }

        if ($orderItemId !== null && $orderItemId > 0) {
            $item = $this->reviews->findOrderItemByIdForUser($orderItemId, $userId);
            if (!$item || (int) $item['product_id'] !== $productId) {
                throw new AppException('Bạn chỉ có thể đánh giá sản phẩm bạn đã mua hợp lệ (BR-017).', 403);
            }
            if (!in_array($item['order_status'], ['delivered', 'completed'], true)) {
                throw new AppException('Đơn hàng cần hoàn tất giao hàng trước khi đánh giá.', 409);
            }
            if ($this->reviews->hasReviewForOrderItem($orderItemId)) {
                throw new AppException('Bạn đã đánh giá sản phẩm trong đơn hàng này rồi.', 409);
            }
        } else {
            $eligible = $this->reviews->findEligibleOrderItem($userId, $productId);
            if (!$eligible) {
                throw new AppException('Chỉ khách hàng đã mua và nhận sản phẩm mới được gửi đánh giá (BR-017).', 403);
            }
            $orderItemId = (int) $eligible['id'];
        }

        return $this->reviews->create($userId, $productId, $orderItemId, $rating, trim($content), $imagePaths);
    }
}
