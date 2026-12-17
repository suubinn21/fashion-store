<?php

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Integrations\BankTransferAdapter;
use App\Integrations\MomoAdapter;
use App\Integrations\VnpayAdapter;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ShippingRepository;
use App\Repositories\UserRepository;
use App\Services\CartService;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\TaxService;

class CartCheckoutController
{
    public function showCart(Request $request): Response
    {
        $summary = (new CartService())->getSummary(Auth::id());
        return Response::view('customer/cart', [
            'pageTitle' => 'Giỏ hàng — Fashion Store',
            'summary' => $summary,
        ]);
    }

    public function addToCart(Request $request): Response
    {
        try {
            $variantId = (int) $request->input('variant_id', 0);
            $qty = max(1, (int) $request->input('quantity', 1));
            (new CartService())->addItem(Auth::id(), $variantId, $qty);
            Session::flash('success', 'Đã thêm sản phẩm vào giỏ hàng.');
            $next = (string) ($request->input('redirect_to') ?? '/cart');
            return Response::redirect($next === 'checkout' ? '/checkout' : '/cart');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect($_SERVER['HTTP_REFERER'] ?? '/products');
        }
    }

    public function updateCartItem(Request $request): Response
    {
        try {
            $itemId = (int) $request->param('id');
            $qty = (int) $request->input('quantity', 1);
            (new CartService())->updateQuantity(Auth::id(), $itemId, $qty);
            Session::flash('success', 'Đã cập nhật giỏ hàng.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/cart');
    }

    public function removeCartItem(Request $request): Response
    {
        try {
            (new CartService())->removeItem(Auth::id(), (int) $request->param('id'));
            Session::flash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/cart');
    }

    public function showCheckout(Request $request): Response
    {
        $summary = (new CartService())->getSummary(Auth::id());
        if (empty($summary['items'])) {
            Session::flash('error', 'Giỏ hàng đang trống. Vui lòng chọn sản phẩm trước khi thanh toán.');
            return Response::redirect('/products');
        }

        $addresses = (new UserRepository())->listAddresses(Auth::id());
        $paymentMethods = (new PaymentRepository())->listActiveMethods();
        $shippingProviders = (new ShippingRepository())->listActiveProviders();
        $loyalty = (new LoyaltyService())->getAccountWithHistory(Auth::id());
        $taxPolicy = (new TaxService())->getActivePolicy();

        return Response::view('customer/checkout', [
            'pageTitle' => 'Thanh toán đơn hàng — Fashion Store',
            'summary' => $summary,
            'addresses' => $addresses,
            'paymentMethods' => $paymentMethods,
            'shippingProviders' => $shippingProviders,
            'loyaltyAccount' => $loyalty['account'],
            'taxPolicy' => $taxPolicy,
        ]);
    }

    public function processCheckout(Request $request): Response
    {
        try {
            $order = (new OrderService())->checkout(Auth::id(), $request->all());
            if ($order['payment_method'] !== 'cod') {
                $paymentInit = (new PaymentService())->initiatePayment($order['order_code'], $order['payment_method'], Auth::id());
                return Response::redirect($paymentInit['redirect_url'] ?? ('/account/orders/' . urlencode($order['order_code'])));
            }
            Session::flash('success', 'Đặt hàng COD thành công! Mã đơn: ' . $order['order_code']);
            return Response::redirect('/account/orders/' . urlencode($order['order_code']));
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/checkout');
        }
    }

    public function showSandboxPayment(Request $request): Response
    {
        $ref = (string) $request->param('reference');
        if (!str_starts_with($ref, 'PAY-')) {
            return Response::abort($request, 404, 'Mã thanh toán không hợp lệ.');
        }
        $orderCode = substr($ref, 4);
        $order = (new OrderRepository())->findByCode($orderCode);
        if (!$order || (int) $order['user_id'] !== Auth::id()) {
            return Response::abort($request, 404, 'Không tìm thấy đơn hàng thanh toán.');
        }
        $paymentInfo = (new PaymentService())->initiatePayment($order['order_code'], $order['payment_method'], Auth::id());

        return Response::view('customer/sandbox_payment', [
            'pageTitle' => 'Cổng Thanh Toán Sandbox — ' . $order['order_code'],
            'order' => $order,
            'paymentInfo' => $paymentInfo,
        ]);
    }

    /**
     * Simulates an authentic signed provider callback via PaymentService::handleWebhook (BR-008).
     */
    public function simulateSandboxCallback(Request $request): Response
    {
        $ref = (string) $request->param('reference');
        $orderCode = substr($ref, 4);
        $order = (new OrderRepository())->findByCode($orderCode);
        if (!$order || (int) $order['user_id'] !== Auth::id()) {
            return Response::abort($request, 404, 'Không tìm thấy đơn hàng.');
        }

        $outcome = (string) ($request->input('outcome') ?? 'success');
        $amount = (float) $order['total_amount'];
        if ($outcome === 'underpaid') {
            $amount = max(1000.0, $amount - 50000.0);
        }

        $svc = new PaymentService();
        $provider = $order['payment_method'];

        try {
            if ($provider === 'vnpay') {
                $adapter = new VnpayAdapter();
                $payload = [
                    'vnp_TmnCode' => 'FS_VNPAY_SANDBOX',
                    'vnp_Amount' => (int) round($amount * 100),
                    'vnp_TxnRef' => $ref,
                    'vnp_TransactionNo' => 'VNP' . time(),
                    'vnp_ResponseCode' => $outcome === 'success' ? '00' : '24',
                    'vnp_TransactionStatus' => $outcome === 'success' ? '00' : '02',
                ];
                $payload['vnp_SecureHash'] = $adapter->signParams($payload);
                $svc->handleWebhook('vnpay', $payload, [], '');
            } elseif ($provider === 'momo') {
                $adapter = new MomoAdapter();
                $payload = [
                    'partnerCode' => 'FS_MOMO_SANDBOX',
                    'orderId' => $ref,
                    'requestId' => $ref . '-' . time(),
                    'amount' => (int) round($amount),
                    'orderInfo' => 'Thanh toan ' . $orderCode,
                    'orderType' => 'momo_wallet',
                    'transId' => 'MOMO' . time(),
                    'resultCode' => $outcome === 'success' ? 0 : 1006,
                    'message' => $outcome === 'success' ? 'Successful.' : 'Cancelled',
                    'payType' => 'qr',
                    'responseTime' => time() * 1000,
                    'extraData' => '',
                ];
                $payload['signature'] = $adapter->signPayload($payload);
                $svc->handleWebhook('momo', $payload, [], '');
            } elseif ($provider === 'bank_transfer') {
                $adapter = new BankTransferAdapter();
                $bankCfg = (require __DIR__ . '/../../../config/payments.php')['bank'];
                $payload = [
                    'event_id' => 'BNK-SIM-' . time() . '-' . bin2hex(random_bytes(2)),
                    'bank_transaction_id' => 'FT' . time(),
                    'account_number' => $bankCfg['account_number'],
                    'amount' => $amount,
                    'transaction_reference' => $ref,
                    'order_code' => $orderCode,
                    'transfer_content' => 'FS ' . $orderCode,
                ];
                $raw = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $sig = $adapter->signRawBody($raw);
                $svc->handleWebhook('bank_transfer', $payload, ['x-webhook-signature' => $sig], $raw);
            }

            if ($outcome === 'underpaid') {
                Session::flash('error', 'Đã mô phỏng chuyển khoản thiếu tiền: đơn hàng đã chuyển vào hàng đợi đối soát (BR-011).');
            } elseif ($outcome === 'success') {
                Session::flash('success', 'Thanh toán Sandbox thành công! Đơn hàng đã được xác nhận.');
            } else {
                Session::flash('error', 'Giao dịch thanh toán mô phỏng thất bại / đã hủy.');
            }
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect('/account/orders/' . urlencode($orderCode));
    }

    public function toggleWishlist(Request $request): Response
    {
        $productId = (int) $request->input('product_id', 0);
        $added = (new ProductRepository())->toggleWishlist(Auth::id(), $productId);
        if ($request->expectsJson()) {
            return Response::json(['success' => true, 'in_wishlist' => $added]);
        }
        Session::flash('success', $added ? 'Đã thêm vào danh sách yêu thích.' : 'Đã bỏ khỏi danh sách yêu thích.');
        return Response::redirect($_SERVER['HTTP_REFERER'] ?? '/account/wishlist');
    }
}
