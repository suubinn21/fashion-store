<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Repositories\CartRepository;
use App\Repositories\CouponRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ShippingRepository;
use App\Repositories\SystemRepository;
use App\Repositories\UserRepository;

class OrderService
{
    private OrderRepository $orders;
    private CartRepository $carts;
    private ProductRepository $products;
    private InventoryService $inventory;
    private TaxService $tax;
    private CouponService $coupons;
    private CouponRepository $couponRepo;
    private PaymentRepository $payments;
    private ShippingRepository $shipping;
    private LoyaltyService $loyalty;
    private UserRepository $users;
    private SystemRepository $system;
    private AuditService $audit;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->orders = new OrderRepository();
        $this->carts = new CartRepository();
        $this->products = new ProductRepository();
        $this->inventory = new InventoryService();
        $this->tax = new TaxService();
        $this->coupons = new CouponService();
        $this->couponRepo = new CouponRepository();
        $this->payments = new PaymentRepository();
        $this->shipping = new ShippingRepository();
        $this->loyalty = new LoyaltyService();
        $this->users = new UserRepository();
        $this->system = new SystemRepository();
        $this->audit = new AuditService();
        $this->notifications = new NotificationService();
    }

    /**
     * Server-side authoritative checkout in one atomic DB transaction (BR-006, BR-012, BR-018).
     */
    public function checkout(int $userId, array $input): array
    {
        $idempotencyKey = !empty($input['idempotency_key']) ? trim((string) $input['idempotency_key']) : null;
        if ($idempotencyKey !== null) {
            $existing = $this->orders->findByIdempotencyKey($idempotencyKey);
            if ($existing) {
                return $this->orders->findById((int) $existing['id']);
            }
        }

        // Resolve shipping address
        $recipientName = trim((string) ($input['recipient_name'] ?? ''));
        $recipientPhone = trim((string) ($input['recipient_phone'] ?? ''));
        $shippingAddress = trim((string) ($input['shipping_address'] ?? ''));
        if (!empty($input['address_id'])) {
            $addr = $this->users->findAddress((int) $input['address_id'], $userId);
            if (!$addr) {
                throw new AppException('Địa chỉ giao hàng không hợp lệ.', 422);
            }
            $recipientName = $addr['recipient_name'];
            $recipientPhone = $addr['phone'];
            $shippingAddress = implode(', ', array_filter([
                $addr['address_detail'],
                $addr['ward_name'],
                $addr['district_name'],
                $addr['province_name'],
            ]));
        }

        if ($recipientName === '' || $recipientPhone === '' || $shippingAddress === '') {
            throw new AppException('Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ giao hàng.', 422);
        }

        $paymentMethodCode = trim((string) ($input['payment_method'] ?? 'cod'));
        $paymentMethod = $this->payments->findMethodByCode($paymentMethodCode);
        if (!$paymentMethod || (int) $paymentMethod['is_active'] !== 1) {
            throw new AppException('Phương thức thanh toán không hợp lệ hoặc tạm ngừng.', 422);
        }

        $shippingCode = trim((string) ($input['shipping_provider_code'] ?? 'ghn_sandbox'));
        $shippingProvider = $this->shipping->findProviderByCode($shippingCode);
        if (!$shippingProvider) {
            throw new AppException('Đơn vị vận chuyển không hợp lệ.', 422);
        }

        $ttlMinutes = max(5, (int) ($this->system->getSetting('reservation_ttl_minutes', '15')));

        $orderId = Database::transaction(function () use (
            $userId,
            $input,
            $idempotencyKey,
            $recipientName,
            $recipientPhone,
            $shippingAddress,
            $shippingProvider,
            $paymentMethod,
            $ttlMinutes
        ): int {
            // Determine line items from DB cart or validated explicit variant_id + quantity pairs (NEVER client prices!)
            $rawItems = [];
            $cartIdToConvert = null;

            if (!empty($input['items']) && is_array($input['items'])) {
                foreach ($input['items'] as $it) {
                    $vid = (int) ($it['variant_id'] ?? 0);
                    $qty = (int) ($it['quantity'] ?? 0);
                    if ($vid <= 0 || $qty <= 0) {
                        throw new AppException('Dữ liệu sản phẩm đặt hàng không hợp lệ.', 422);
                    }
                    $rawItems[$vid] = ($rawItems[$vid] ?? 0) + $qty;
                }
            } else {
                $cartItems = $this->carts->getCartItems($userId);
                if (empty($cartItems)) {
                    throw new AppException('Giỏ hàng của bạn đang trống.', 422);
                }
                foreach ($cartItems as $ci) {
                    $cartIdToConvert = (int) $ci['cart_id'];
                    $rawItems[(int) $ci['variant_id']] = (int) $ci['quantity'];
                }
            }

            if (empty($rawItems)) {
                throw new AppException('Không có sản phẩm nào để đặt hàng.', 422);
            }

            // Hydrate authoritative prices & product info from DB
            $lines = [];
            $subtotal = 0.0;
            $reservePayload = [];
            foreach ($rawItems as $variantId => $qty) {
                $variant = $this->products->findVariantById((int) $variantId);
                if (!$variant || (int) $variant['status'] !== 1 || $variant['product_status'] !== 'active') {
                    throw new AppException('Sản phẩm trong đơn đã ngừng bán.', 409);
                }
                $unitPrice = (float) $variant['price'];
                $lineSub = round($unitPrice * $qty, 2);
                $subtotal += $lineSub;
                $lines[] = [
                    'variant' => $variant,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_subtotal' => $lineSub,
                ];
                $reservePayload[] = ['variant_id' => (int) $variantId, 'quantity' => $qty];
            }
            $subtotal = round($subtotal, 2);
            $shippingFee = (float) $shippingProvider['base_fee'];

            // Coupon validation & discount
            $couponCode = !empty($input['coupon_code']) ? strtoupper(trim((string) $input['coupon_code'])) : null;
            $couponDiscount = 0.0;
            $shippingDiscount = 0.0;
            $couponId = null;

            if ($couponCode !== null && $couponCode !== '') {
                $cResult = $this->coupons->validateAndCalculate($couponCode, $userId, $subtotal, $shippingFee, true);
                $couponId = (int) $cResult['coupon']['id'];
                $couponDiscount = (float) $cResult['order_discount'];
                $shippingDiscount = (float) $cResult['shipping_discount'];
            }

            $effectiveShippingFee = max(0.0, round($shippingFee - $shippingDiscount, 2));

            // Loyalty points redemption
            $requestedPoints = max(0, (int) ($input['redeem_points'] ?? 0));
            $loyaltyUsed = 0;
            $loyaltyDiscount = 0.0;
            if ($requestedPoints > 0) {
                $redeemCalc = $this->loyalty->calculateRedeemDiscount($requestedPoints, max(0.0, $subtotal - $couponDiscount));
                $loyaltyUsed = (int) $redeemCalc['points'];
                $loyaltyDiscount = (float) $redeemCalc['discount'];
            }

            // Prorate order discount & calculate itemized VAT snapshots
            $taxPolicy = $this->tax->getActivePolicy();
            $totalTax = 0.0;
            $totalItemNetGross = 0.0;
            $remainingCoupon = $couponDiscount;
            $lineCount = count($lines);

            foreach ($lines as $idx => &$line) {
                if ($idx === $lineCount - 1) {
                    $lineCouponDiscount = round($remainingCoupon, 2);
                } else {
                    $ratio = $subtotal > 0 ? ($line['line_subtotal'] / $subtotal) : 0.0;
                    $lineCouponDiscount = round($couponDiscount * $ratio, 2);
                    $remainingCoupon -= $lineCouponDiscount;
                }
                $afterDiscount = max(0.0, round($line['line_subtotal'] - $lineCouponDiscount, 2));
                $taxCalc = $this->tax->computeForAmount($afterDiscount, $taxPolicy);

                $line['discount_amount'] = $lineCouponDiscount;
                $line['tax_calc'] = $taxCalc;
                $line['total_price'] = $taxCalc['gross_amount'];
                $totalTax += $taxCalc['tax_amount'];
                $totalItemNetGross += $taxCalc['gross_amount'];
            }
            unset($line);

            $totalTax = round($totalTax, 2);
            $grandTotal = round(max(0.0, $totalItemNetGross - $loyaltyDiscount) + $effectiveShippingFee, 2);

            $isCod = $paymentMethod['code'] === 'cod';
            $orderStatus = $isCod ? 'pending_confirmation' : 'pending_payment';
            $paymentStatus = $isCod ? 'unpaid' : 'pending';
            $expiresAt = gmdate('Y-m-d H:i:s', time() + ($ttlMinutes * 60));
            $orderCode = 'FS-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $oid = $this->orders->createOrder([
                'order_code' => $orderCode,
                'user_id' => $userId,
                'idempotency_key' => $idempotencyKey,
                'recipient_name' => $recipientName,
                'recipient_phone' => $recipientPhone,
                'shipping_address' => $shippingAddress,
                'shipping_provider_code' => $shippingProvider['code'],
                'subtotal' => $subtotal,
                'discount_amount' => round($couponDiscount + $shippingDiscount, 2),
                'loyalty_discount_amount' => $loyaltyDiscount,
                'shipping_fee' => $effectiveShippingFee,
                'tax_amount' => $totalTax,
                'total_amount' => $grandTotal,
                'coupon_code' => $couponCode,
                'loyalty_points_used' => $loyaltyUsed,
                'payment_method' => $paymentMethod['code'],
                'payment_status' => $paymentStatus,
                'order_status' => $orderStatus,
                'note' => trim((string) ($input['note'] ?? '')) ?: null,
                'expires_at' => $isCod ? null : $expiresAt,
            ]);

            foreach ($lines as $line) {
                $v = $line['variant'];
                $oiId = $this->orders->createOrderItem([
                    'order_id' => $oid,
                    'variant_id' => (int) $v['id'],
                    'product_id' => (int) $v['product_id'],
                    'product_name' => $v['product_name'],
                    'sku' => $v['sku'],
                    'size_name' => $v['size_name'],
                    'color_name' => $v['color_name'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => $line['discount_amount'],
                    'tax_amount' => $line['tax_calc']['tax_amount'],
                    'total_price' => $line['total_price'],
                ]);
                $this->orders->createOrderItemTax([
                    'order_item_id' => $oiId,
                    'tax_rate_id' => $line['tax_calc']['tax_rate_id'],
                    'tax_name_snapshot' => $line['tax_calc']['tax_name_snapshot'],
                    'rate_snapshot' => $line['tax_calc']['rate_snapshot'],
                    'is_inclusive_snapshot' => $line['tax_calc']['is_inclusive_snapshot'],
                    'taxable_amount' => $line['tax_calc']['taxable_amount'],
                    'tax_amount' => $line['tax_calc']['tax_amount'],
                    'gross_amount' => $line['tax_calc']['gross_amount'],
                ]);
            }

            // Atomic FOR UPDATE inventory reservation
            $this->inventory->reserveForOrder($oid, $reservePayload, $isCod ? 10080 : $ttlMinutes);

            if ($couponId !== null) {
                $this->couponRepo->recordUsage($couponId, $userId, $oid, round($couponDiscount + $shippingDiscount, 2));
            }
            if ($loyaltyUsed > 0) {
                $this->loyalty->redeemForOrder($userId, $oid, $orderCode, $loyaltyUsed);
            }

            $payRef = 'PAY-' . $orderCode;
            $this->payments->createPayment($oid, (int) $paymentMethod['id'], $grandTotal, $payRef);

            $this->orders->addStatusHistory(
                $oid,
                null,
                $orderStatus,
                $userId,
                $isCod ? 'Đơn hàng COD được tạo (chưa thanh toán)' : 'Đơn hàng chờ thanh toán trực tuyến'
            );

            if ($cartIdToConvert !== null) {
                $this->carts->markCartConverted($cartIdToConvert);
            }

            $this->notifications->notifyUser($userId, 'order', "Đặt hàng thành công {$orderCode}", 'Tổng tiền: ' . vnd($grandTotal));
            $this->notifications->notifyAdmins('order_new', "Đơn hàng mới {$orderCode}", "Khách {$recipientName} - " . vnd($grandTotal));

            return $oid;
        });

        return $this->orders->findById($orderId);
    }

    public function cancelOrder(string $orderCode, int $actorId, string $reason = 'Khách hàng hủy đơn', bool $isStaff = false): array
    {
        return Database::transaction(function () use ($orderCode, $actorId, $reason, $isStaff): array {
            $order = $this->orders->findByCode($orderCode, true);
            if (!$order) {
                throw new AppException('Không tìm thấy đơn hàng.', 404);
            }
            if (!$isStaff && (int) $order['user_id'] !== $actorId) {
                throw new AppException('Bạn không có quyền hủy đơn hàng này.', 403);
            }
            if ($order['order_status'] === 'cancelled') {
                return $order; // Idempotent
            }
            $cancellable = ['pending_payment', 'pending_confirmation', 'confirmed'];
            if (!in_array($order['order_status'], $cancellable, true)) {
                throw new AppException('Đơn hàng đã ở trạng thái không thể hủy trực tiếp.', 409);
            }

            // Release active reservation (throws if already consumed)
            $this->inventory->releaseReservation((int) $order['id'], 'released', $actorId);
            $this->couponRepo->releaseUsageByOrder((int) $order['id']);
            if ((int) $order['loyalty_points_used'] > 0) {
                $this->loyalty->restoreRedeemedOnCancel((int) $order['user_id'], (int) $order['id'], $order['order_code'], (int) $order['loyalty_points_used']);
            }

            $oldStatus = $order['order_status'];
            $this->orders->updateStatuses((int) $order['id'], 'cancelled');
            $this->orders->addStatusHistory((int) $order['id'], $oldStatus, 'cancelled', $actorId, $reason ?: 'Hủy đơn hàng');
            $this->audit->log($actorId, 'order.cancel', 'order', (int) $order['id'], ['order_status' => $oldStatus], ['order_status' => 'cancelled', 'reason' => $reason]);

            return $this->orders->findById((int) $order['id']);
        });
    }

    public function updateStatus(string $orderCode, string $newStatus, int $actorId, ?string $note = null): array
    {
        $allowedTransitions = [
            'pending_payment' => ['confirmed', 'cancelled'],
            'pending_confirmation' => ['confirmed', 'processing', 'cancelled'],
            'confirmed' => ['processing', 'packed', 'cancelled'],
            'processing' => ['packed', 'shipping'],
            'packed' => ['shipping'],
            'shipping' => ['delivered'],
            'delivered' => ['completed'],
            'completed' => [],
            'cancelled' => [],
            'returned' => [],
        ];

        return Database::transaction(function () use ($orderCode, $newStatus, $actorId, $note, $allowedTransitions): array {
            $order = $this->orders->findByCode($orderCode, true);
            if (!$order) {
                throw new AppException('Không tìm thấy đơn hàng.', 404);
            }
            $oldStatus = $order['order_status'];
            if ($oldStatus === $newStatus) {
                return $order;
            }
            if (!isset($allowedTransitions[$oldStatus]) || !in_array($newStatus, $allowedTransitions[$oldStatus], true)) {
                throw new AppException("Không thể chuyển trạng thái đơn từ {$oldStatus} sang {$newStatus}.", 409);
            }
            if ($newStatus === 'cancelled') {
                return $this->cancelOrder($orderCode, $actorId, $note ?? 'Nhân viên hủy đơn', true);
            }

            $this->orders->updateStatuses((int) $order['id'], $newStatus);
            $this->orders->addStatusHistory((int) $order['id'], $oldStatus, $newStatus, $actorId, $note);
            $this->audit->log($actorId, 'order.update_status', 'order', (int) $order['id'], ['order_status' => $oldStatus], ['order_status' => $newStatus, 'note' => $note]);

            if ($newStatus === 'completed' && $order['payment_status'] === 'paid') {
                $eligibleAmount = max(0.0, (float) $order['subtotal'] - (float) $order['discount_amount'] - (float) $order['loyalty_discount_amount']);
                $this->loyalty->earnForOrder((int) $order['user_id'], (int) $order['id'], $order['order_code'], $eligibleAmount);
            }

            $this->notifications->notifyUser((int) $order['user_id'], 'order_status', "Cập nhật đơn {$order['order_code']}", "Trạng thái mới: {$newStatus}");

            return $this->orders->findById((int) $order['id']);
        });
    }
}
