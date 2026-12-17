<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ChatRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReturnRepository;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\ChatService;
use App\Services\CouponService;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ReturnService;
use App\Services\ReviewService;
use App\Services\ShippingService;
use Throwable;

class ApiController
{
    public function health(Request $request): Response
    {
        try {
            $ok = Database::connection()->query("SELECT 1")->fetchColumn();
            return Response::json([
                'status' => 'ok',
                'database' => $ok == 1 ? 'connected' : 'error',
                'utc_time' => gmdate('Y-m-d\TH:i:s\Z'),
            ]);
        } catch (Throwable $e) {
            return Response::json(['status' => 'error', 'message' => $e->getMessage()], 503);
        }
    }

    public function register(Request $request): Response
    {
        $user = (new AuthService())->register($request->all());
        Auth::loginUser((int) $user['id']);
        return Response::json([
            'success' => true,
            'user' => [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'role' => $user['role_name'],
            ],
            'csrf_token' => Csrf::token(),
        ], 201);
    }

    public function login(Request $request): Response
    {
        $identifier = (string) ($request->input('identifier') ?? $request->input('email') ?? '');
        $password = (string) ($request->input('password') ?? '');
        $user = (new AuthService())->login($identifier, $password);

        return Response::json([
            'success' => true,
            'user' => [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role_name'],
            ],
            'csrf_token' => Csrf::token(),
        ]);
    }

    public function logout(Request $request): Response
    {
        Auth::logout();
        return Response::json(['success' => true]);
    }

    public function forgotPassword(Request $request): Response
    {
        (new AuthService())->requestPasswordReset((string) ($request->input('email') ?? ''));
        return Response::json([
            'success' => true,
            'message' => 'Nếu email tồn tại trong hệ thống, hướng dẫn đặt lại mật khẩu đã được gửi.',
        ]);
    }

    public function resetPassword(Request $request): Response
    {
        (new AuthService())->resetPassword((string) ($request->input('token') ?? ''), (string) ($request->input('password') ?? ''));
        return Response::json(['success' => true, 'message' => 'Đặt lại mật khẩu thành công.']);
    }

    public function products(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $result = (new ProductRepository())->searchCatalog($request->query(), $page, 12);
        return Response::json(['success' => true, 'data' => $result]);
    }

    public function productDetail(Request $request): Response
    {
        $slug = (string) $request->param('slug');
        $product = (new ProductRepository())->findBySlug($slug, true);
        if (!$product) {
            return Response::json(['success' => false, 'error' => 'Không tìm thấy sản phẩm.'], 404);
        }
        return Response::json(['success' => true, 'data' => $product]);
    }

    public function getCart(Request $request): Response
    {
        $summary = (new CartService())->getSummary(Auth::id());
        return Response::json(['success' => true, 'data' => $summary]);
    }

    public function addCartItem(Request $request): Response
    {
        $variantId = (int) $request->input('variant_id', 0);
        $quantity = (int) $request->input('quantity', 1);
        $res = (new CartService())->addItem(Auth::id(), $variantId, $quantity);
        return Response::json(['success' => true, 'data' => $res], 201);
    }

    public function updateCartItem(Request $request): Response
    {
        $itemId = (int) $request->param('id');
        $quantity = (int) $request->input('quantity', 1);
        $res = (new CartService())->updateQuantity(Auth::id(), $itemId, $quantity);
        return Response::json(['success' => true, 'data' => $res]);
    }

    public function deleteCartItem(Request $request): Response
    {
        $itemId = (int) $request->param('id');
        $res = (new CartService())->removeItem(Auth::id(), $itemId);
        return Response::json(['success' => true, 'data' => $res]);
    }

    public function previewCoupon(Request $request): Response
    {
        $code = (string) $request->input('code', '');
        $subtotal = (float) $request->input('subtotal', 0);
        $shippingFee = (float) $request->input('shipping_fee', 30000);
        $res = (new CouponService())->validateAndCalculate($code, Auth::id(), $subtotal, $shippingFee);
        return Response::json(['success' => true, 'data' => [
            'code' => $res['coupon']['code'],
            'order_discount' => $res['order_discount'],
            'shipping_discount' => $res['shipping_discount'],
            'total_discount' => $res['total_discount'],
        ]]);
    }

    public function checkout(Request $request): Response
    {
        $order = (new OrderService())->checkout(Auth::id(), $request->all());
        $paymentInfo = null;
        if ($order['payment_method'] !== 'cod') {
            $paymentInfo = (new PaymentService())->initiatePayment($order['order_code'], $order['payment_method'], Auth::id());
        }
        return Response::json([
            'success' => true,
            'order' => $order,
            'payment' => $paymentInfo,
        ], 201);
    }

    public function orderDetail(Request $request): Response
    {
        $code = (string) $request->param('code');
        $order = (new OrderRepository())->findByCode($code);
        if (!$order) {
            return Response::json(['success' => false, 'error' => 'Không tìm thấy đơn hàng.'], 404);
        }
        if ((int) $order['user_id'] !== Auth::id() && !Auth::can('order.view')) {
            return Response::json(['success' => false, 'error' => 'Không có quyền xem đơn hàng này.'], 403);
        }
        return Response::json(['success' => true, 'data' => $order]);
    }

    public function cancelOrder(Request $request): Response
    {
        $code = (string) $request->param('code');
        $reason = trim((string) ($request->input('reason') ?? 'Khách hủy đơn hàng'));
        $order = (new OrderService())->cancelOrder($code, Auth::id(), $reason, Auth::can('order.update'));
        return Response::json(['success' => true, 'data' => $order]);
    }

    public function createVnpayPayment(Request $request): Response
    {
        $orderCode = (string) $request->input('order_code', '');
        $data = (new PaymentService())->initiatePayment($orderCode, 'vnpay', Auth::id());
        return Response::json(['success' => true, 'data' => $data]);
    }

    public function createMomoPayment(Request $request): Response
    {
        $orderCode = (string) $request->input('order_code', '');
        $data = (new PaymentService())->initiatePayment($orderCode, 'momo', Auth::id());
        return Response::json(['success' => true, 'data' => $data]);
    }

    public function createBankPayment(Request $request): Response
    {
        $orderCode = (string) $request->input('order_code', '');
        $data = (new PaymentService())->initiatePayment($orderCode, 'bank_transfer', Auth::id());
        return Response::json(['success' => true, 'data' => $data]);
    }

    public function vnpayIpn(Request $request): Response
    {
        $payload = !empty($request->all()) ? $request->all() : $request->query();
        $res = (new PaymentService())->handleWebhook('vnpay', $payload, $request->headers(), $request->rawBody());
        return Response::json($res);
    }

    public function momoIpn(Request $request): Response
    {
        $res = (new PaymentService())->handleWebhook('momo', $request->all(), $request->headers(), $request->rawBody());
        return Response::json($res);
    }

    public function bankWebhook(Request $request): Response
    {
        $res = (new PaymentService())->handleWebhook('bank_transfer', $request->all(), $request->headers(), $request->rawBody());
        return Response::json($res);
    }

    public function shippingWebhook(Request $request): Response
    {
        $res = (new ShippingService())->handleWebhook($request->all(), $request->headers(), $request->rawBody());
        return Response::json($res);
    }

    public function loyalty(Request $request): Response
    {
        $data = (new LoyaltyService())->getAccountWithHistory(Auth::id());
        return Response::json(['success' => true, 'data' => $data]);
    }

    public function submitReview(Request $request): Response
    {
        $id = (new ReviewService())->submitReview(
            Auth::id(),
            (int) $request->input('product_id', 0),
            $request->input('order_item_id') ? (int) $request->input('order_item_id') : null,
            (int) $request->input('rating', 5),
            (string) $request->input('content', '')
        );
        return Response::json(['success' => true, 'review_id' => $id], 201);
    }

    public function submitReturn(Request $request): Response
    {
        $id = (new ReturnService())->createReturnRequest(
            Auth::id(),
            (string) $request->input('order_code', ''),
            (string) $request->input('reason', ''),
            (array) $request->input('items', [])
        );
        $ret = (new ReturnRepository())->findById($id);
        return Response::json(['success' => true, 'data' => $ret], 201);
    }

    public function listChatMessages(Request $request): Response
    {
        $convId = (int) $request->query('conversation_id', 0);
        $repo = new ChatRepository();
        if ($convId > 0) {
            $conv = $repo->findById($convId);
            if (!$conv || ((int) $conv['customer_id'] !== Auth::id() && !Auth::can('chat.reply'))) {
                return Response::json(['success' => false, 'error' => 'Không có quyền truy cập hội thoại.'], 403);
            }
            $repo->markReadForViewer($convId, Auth::id());
            return Response::json(['success' => true, 'conversation' => $conv, 'messages' => $repo->listMessages($convId)]);
        }
        return Response::json(['success' => true, 'conversations' => $repo->listCustomerConversations(Auth::id())]);
    }

    public function sendChatMessage(Request $request): Response
    {
        $convId = $request->input('conversation_id') ? (int) $request->input('conversation_id') : null;
        $content = (string) $request->input('content', '');
        $subject = (string) ($request->input('subject') ?? 'Hỗ trợ khách hàng');
        $res = (new ChatService())->startOrReplyAsCustomer(Auth::id(), $convId, $content, $subject);
        return Response::json(['success' => true, 'data' => $res], 201);
    }
}
