<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Repositories\CouponRepository;

class CouponService
{
    private CouponRepository $coupons;
    private AuditService $audit;

    public function __construct()
    {
        $this->coupons = new CouponRepository();
        $this->audit = new AuditService();
    }

    public function validateAndCalculate(string $code, int $userId, float $subtotal, float $shippingFee, bool $forUpdate = false): array
    {
        $coupon = $this->coupons->findByCode($code, $forUpdate);
        if (!$coupon) {
            throw new AppException('Mã giảm giá không tồn tại.', 404);
        }
        if ((int) $coupon['status'] !== 1) {
            throw new AppException('Mã giảm giá hiện đã ngừng áp dụng.', 422);
        }

        $now = gmdate('Y-m-d H:i:s');
        if ($now < $coupon['start_at']) {
            throw new AppException('Mã giảm giá chưa đến thời gian hiệu lực.', 422);
        }
        if ($now > $coupon['end_at']) {
            throw new AppException('Mã giảm giá đã hết hạn sử dụng.', 422);
        }
        if ($subtotal < (float) $coupon['min_order_value']) {
            throw new AppException('Đơn hàng cần tối thiểu ' . vnd($coupon['min_order_value']) . ' để áp dụng mã này.', 422);
        }
        if ($coupon['usage_limit'] !== null) {
            $usedTotal = $this->coupons->countTotalUsages((int) $coupon['id']);
            if ($usedTotal >= (int) $coupon['usage_limit']) {
                throw new AppException('Mã giảm giá đã hết lượt sử dụng.', 422);
            }
        }
        if ($coupon['per_user_limit'] !== null) {
            $usedByUser = $this->coupons->countUserUsages((int) $coupon['id'], $userId);
            if ($usedByUser >= (int) $coupon['per_user_limit']) {
                throw new AppException('Bạn đã đạt giới hạn sử dụng mã giảm giá này.', 422);
            }
        }

        $orderDiscount = 0.0;
        $shippingDiscount = 0.0;

        if ($coupon['discount_type'] === 'percentage') {
            $orderDiscount = round($subtotal * ((float) $coupon['discount_value']) / 100.0, 2);
            if ($coupon['max_discount'] !== null) {
                $orderDiscount = min($orderDiscount, (float) $coupon['max_discount']);
            }
            $orderDiscount = min($orderDiscount, $subtotal);
        } elseif ($coupon['discount_type'] === 'fixed') {
            $orderDiscount = min($subtotal, (float) $coupon['discount_value']);
        } elseif ($coupon['discount_type'] === 'free_shipping') {
            $cap = $coupon['max_discount'] !== null ? (float) $coupon['max_discount'] : $shippingFee;
            $shippingDiscount = min($shippingFee, $cap);
        }

        return [
            'coupon' => $coupon,
            'order_discount' => round($orderDiscount, 2),
            'shipping_discount' => round($shippingDiscount, 2),
            'total_discount' => round($orderDiscount + $shippingDiscount, 2),
        ];
    }

    public function createCoupon(array $data, int $actorId): int
    {
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($code === '' || empty($data['start_at']) || empty($data['end_at'])) {
            throw new AppException('Vui lòng nhập đầy đủ mã và thời gian áp dụng.', 422);
        }
        $id = $this->coupons->create($data);
        $this->audit->log($actorId, 'coupon.create', 'coupon', $id, null, ['code' => $code]);
        return $id;
    }
}
