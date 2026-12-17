<?php

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\ChatRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReturnRepository;
use App\Repositories\UserRepository;
use App\Services\ChatService;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use App\Services\ReturnService;
use App\Services\ReviewService;

class AccountController
{
    public function profile(Request $request): Response
    {
        $user = Auth::user();
        $orders = (new OrderRepository())->listByUser(Auth::id());
        $loyalty = (new LoyaltyService())->getAccountWithHistory(Auth::id());
        $addresses = (new UserRepository())->listAddresses(Auth::id());

        return Response::view('customer/account', [
            'pageTitle' => 'Tài khoản của tôi — Fashion Store',
            'user' => $user,
            'ordersCount' => count($orders),
            'recentOrders' => array_slice($orders, 0, 5),
            'loyaltyAccount' => $loyalty['account'],
            'addresses' => $addresses,
        ]);
    }

    public function orders(Request $request): Response
    {
        $orders = (new OrderRepository())->listByUser(Auth::id());
        return Response::view('customer/orders', [
            'pageTitle' => 'Đơn hàng của tôi — Fashion Store',
            'orders' => $orders,
        ]);
    }

    public function orderDetail(Request $request): Response
    {
        $code = (string) $request->param('code');
        $order = (new OrderRepository())->findByCode($code);
        if (!$order || (int) $order['user_id'] !== Auth::id()) {
            return Response::abort($request, 404, 'Không tìm thấy đơn hàng của bạn.');
        }

        return Response::view('customer/order_detail', [
            'pageTitle' => 'Đơn hàng ' . $order['order_code'] . ' — Fashion Store',
            'order' => $order,
        ]);
    }

    public function cancelOrder(Request $request): Response
    {
        $code = (string) $request->param('code');
        try {
            $reason = trim((string) ($request->input('reason') ?? 'Khách hàng chủ động hủy đơn'));
            (new OrderService())->cancelOrder($code, Auth::id(), $reason, false);
            Session::flash('success', "Đã hủy đơn hàng {$code} và giải phóng giữ chỗ tồn kho.");
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/account/orders/' . urlencode($code));
    }

    public function returns(Request $request): Response
    {
        $returns = (new ReturnRepository())->listAll(Auth::id());
        $orders = array_filter(
            (new OrderRepository())->listByUser(Auth::id()),
            static fn($o) => in_array($o['order_status'], ['delivered', 'completed'], true)
        );
        return Response::view('customer/returns', [
            'pageTitle' => 'Đổi trả & Hoàn tiền — Fashion Store',
            'returns' => $returns,
            'eligibleOrders' => $orders,
        ]);
    }

    public function createReturn(Request $request): Response
    {
        try {
            $orderCode = (string) $request->input('order_code', '');
            $reason = (string) $request->input('reason', '');
            $itemsRaw = (array) $request->input('items', []);
            $items = [];
            foreach ($itemsRaw as $oiId => $qty) {
                $q = (int) $qty;
                if ($q > 0) {
                    $items[] = ['order_item_id' => (int) $oiId, 'quantity' => $q];
                }
            }
            (new ReturnService())->createReturnRequest(Auth::id(), $orderCode, $reason, $items);
            Session::flash('success', 'Đã gửi yêu cầu đổi trả thành công. Nhân viên sẽ tiếp nhận và kiểm tra sớm.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/account/returns');
    }

    public function wishlist(Request $request): Response
    {
        $items = (new ProductRepository())->listWishlist(Auth::id());
        return Response::view('customer/wishlist', [
            'pageTitle' => 'Sản phẩm yêu thích — Fashion Store',
            'items' => $items,
        ]);
    }

    public function addresses(Request $request): Response
    {
        $addresses = (new UserRepository())->listAddresses(Auth::id());
        return Response::view('customer/addresses', [
            'pageTitle' => 'Sổ địa chỉ — Fashion Store',
            'addresses' => $addresses,
        ]);
    }

    public function createAddress(Request $request): Response
    {
        $name = trim((string) $request->input('recipient_name', ''));
        $phone = trim((string) $request->input('phone', ''));
        $detail = trim((string) $request->input('address_detail', ''));
        if ($name === '' || $phone === '' || $detail === '') {
            Session::flash('error', 'Vui lòng điền đầy đủ thông tin địa chỉ.');
            return Response::redirect('/account/addresses');
        }
        (new UserRepository())->createAddress(Auth::id(), $request->all());
        Session::flash('success', 'Đã thêm địa chỉ giao hàng mới.');
        return Response::redirect('/account/addresses');
    }

    public function deleteAddress(Request $request): Response
    {
        (new UserRepository())->deleteAddress((int) $request->param('id'), Auth::id());
        Session::flash('success', 'Đã xóa địa chỉ.');
        return Response::redirect('/account/addresses');
    }

    public function loyalty(Request $request): Response
    {
        $data = (new LoyaltyService())->getAccountWithHistory(Auth::id());
        return Response::view('customer/loyalty', [
            'pageTitle' => 'Điểm thành viên — Fashion Store',
            'account' => $data['account'],
            'transactions' => $data['transactions'],
        ]);
    }

    public function submitReview(Request $request): Response
    {
        $slug = (string) $request->input('product_slug', '');
        try {
            (new ReviewService())->submitReview(
                Auth::id(),
                (int) $request->input('product_id', 0),
                $request->input('order_item_id') ? (int) $request->input('order_item_id') : null,
                (int) $request->input('rating', 5),
                (string) $request->input('content', '')
            );
            Session::flash('success', 'Cảm ơn bạn đã gửi đánh giá sản phẩm!');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect($slug ? '/products/' . urlencode($slug) : '/account/orders');
    }

    public function chat(Request $request): Response
    {
        $repo = new ChatRepository();
        $conversations = $repo->listCustomerConversations(Auth::id());
        $activeId = (int) ($request->query('c') ?? ($conversations[0]['id'] ?? 0));
        $activeConv = null;
        $messages = [];
        if ($activeId > 0) {
            $conv = $repo->findById($activeId);
            if ($conv && (int) $conv['customer_id'] === Auth::id()) {
                $activeConv = $conv;
                $repo->markReadForViewer($activeId, Auth::id());
                $messages = $repo->listMessages($activeId);
            }
        }

        return Response::view('customer/chat', [
            'pageTitle' => 'Chat hỗ trợ — Fashion Store',
            'conversations' => $conversations,
            'activeConv' => $activeConv,
            'messages' => $messages,
        ]);
    }

    public function sendChat(Request $request): Response
    {
        try {
            $convId = $request->input('conversation_id') ? (int) $request->input('conversation_id') : null;
            $res = (new ChatService())->startOrReplyAsCustomer(
                Auth::id(),
                $convId,
                (string) $request->input('content', ''),
                (string) ($request->input('subject') ?? 'Tư vấn thời trang')
            );
            return Response::redirect('/account/chat?c=' . $res['conversation_id']);
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/account/chat');
        }
    }
}
