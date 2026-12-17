<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\ChatRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ReturnRepository;
use App\Repositories\UserRepository;
use App\Services\ChatService;
use App\Services\OrderService;
use App\Services\ReportService;
use App\Services\ReturnService;

class StaffController
{
    public function dashboard(Request $request): Response
    {
        $orders = (new OrderRepository())->listAll();
        $pendingOrders = array_filter($orders, static fn($o) => in_array($o['order_status'], ['pending_confirmation', 'confirmed', 'processing'], true));
        $conversations = (new ChatRepository())->listAllForStaff();
        $returns = (new ReturnRepository())->listAll();
        $report = (new ReportService())->getOverview(gmdate('Y-m-d', strtotime('-7 days')), gmdate('Y-m-d'), false);

        return Response::view('staff/dashboard', [
            'pageTitle' => 'Bàn làm việc Nhân viên — Fashion Store',
            'pendingOrders' => array_slice($pendingOrders, 0, 8),
            'conversations' => array_slice($conversations, 0, 6),
            'returnsCount' => count(array_filter($returns, static fn($r) => in_array($r['status'], ['pending', 'inspecting'], true))),
            'report' => $report,
        ], 'layouts/staff');
    }

    public function orders(Request $request): Response
    {
        $filters = $request->query();
        $orders = (new OrderRepository())->listAll($filters);
        return Response::view('staff/orders', [
            'pageTitle' => 'Hỗ trợ đơn hàng — Staff',
            'orders' => $orders,
            'filters' => $filters,
        ], 'layouts/staff');
    }

    public function orderDetail(Request $request): Response
    {
        $code = (string) $request->param('code');
        $order = (new OrderRepository())->findByCode($code);
        if (!$order) {
            return Response::abort($request, 404, 'Không tìm thấy đơn hàng.');
        }
        return Response::view('staff/order_detail', [
            'pageTitle' => 'Chi tiết đơn ' . $order['order_code'] . ' — Staff',
            'order' => $order,
        ], 'layouts/staff');
    }

    public function updateOrderStatus(Request $request): Response
    {
        $code = (string) $request->param('code');
        try {
            (new OrderService())->updateStatus($code, (string) $request->input('status', ''), Auth::id(), $request->input('note'));
            Session::flash('success', 'Đã cập nhật trạng thái đơn hàng.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/staff/orders/' . urlencode($code));
    }

    public function customers(Request $request): Response
    {
        $q = $request->query('q');
        $customers = (new UserRepository())->listByRoles(['customer'], $q);
        return Response::view('staff/customers', [
            'pageTitle' => 'Tra cứu khách hàng — Staff',
            'customers' => $customers,
            'q' => $q,
        ], 'layouts/staff');
    }

    public function inventory(Request $request): Response
    {
        $q = $request->query('q');
        $lowOnly = !empty($request->query('low_stock'));
        $inventory = (new InventoryRepository())->listInventory($q, $lowOnly);
        return Response::view('staff/inventory', [
            'pageTitle' => 'Tra cứu tồn kho — Staff',
            'inventory' => $inventory,
            'q' => $q,
            'lowOnly' => $lowOnly,
        ], 'layouts/staff');
    }

    public function returns(Request $request): Response
    {
        return Response::view('staff/returns', [
            'pageTitle' => 'Tiếp nhận đổi trả — Staff',
            'returns' => (new ReturnRepository())->listAll(),
        ], 'layouts/staff');
    }

    public function inspectReturn(Request $request): Response
    {
        $id = (int) $request->param('id');
        try {
            $conditions = (array) $request->input('condition', []);
            $resolutions = (array) $request->input('resolution', []);
            $items = [];
            foreach ($conditions as $riId => $cond) {
                $items[(int) $riId] = [
                    'condition' => $cond,
                    'resolution' => $resolutions[$riId] ?? 'restock',
                ];
            }
            (new ReturnService())->staffInspect($id, $items, (string) ($request->input('staff_note') ?? ''), Auth::id());
            Session::flash('success', 'Đã ghi nhận kết quả kiểm tra hàng hoàn.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/staff/returns');
    }

    public function chat(Request $request): Response
    {
        $repo = new ChatRepository();
        $conversations = $repo->listAllForStaff();
        $activeId = (int) ($request->query('c') ?? ($conversations[0]['id'] ?? 0));
        $activeConv = null;
        $messages = [];
        if ($activeId > 0) {
            $activeConv = $repo->findById($activeId);
            if ($activeConv) {
                $repo->markReadForViewer($activeId, Auth::id());
                $messages = $repo->listMessages($activeId);
            }
        }
        return Response::view('staff/chat', [
            'pageTitle' => 'Chat hỗ trợ khách hàng — Staff',
            'conversations' => $conversations,
            'activeConv' => $activeConv,
            'messages' => $messages,
        ], 'layouts/staff');
    }

    public function replyChat(Request $request): Response
    {
        $convId = (int) $request->input('conversation_id', 0);
        try {
            (new ChatService())->replyAsStaff(Auth::id(), $convId, (string) $request->input('content', ''));
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/staff/chat?c=' . $convId);
    }
}
