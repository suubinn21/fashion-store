<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\InventoryRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\ReturnRepository;
use App\Services\AuthService;
use App\Services\CatalogService;
use App\Services\ChatService;
use App\Services\CouponService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Services\ReturnService;
use App\Services\ShippingService;
use App\Services\TaxService;

class AdminApiController
{
    public function createProduct(Request $request): Response
    {
        $id = (new CatalogService())->createProduct($request->all(), Auth::id());
        return Response::json(['success' => true, 'product_id' => $id], 201);
    }

    public function createVariant(Request $request): Response
    {
        $productId = (int) $request->param('id');
        $id = (new CatalogService())->createVariant($productId, $request->all(), Auth::id());
        return Response::json(['success' => true, 'variant_id' => $id], 201);
    }

    public function inventoryList(Request $request): Response
    {
        $rows = (new InventoryRepository())->listInventory($request->query('q'), !empty($request->query('low_stock')));
        return Response::json(['success' => true, 'data' => $rows]);
    }

    public function adjustInventory(Request $request): Response
    {
        $res = (new InventoryService())->adjustStock(
            (int) $request->input('variant_id', 0),
            (int) $request->input('delta', 0),
            (string) $request->input('reason', ''),
            Auth::id()
        );
        return Response::json(['success' => true, 'data' => $res]);
    }

    public function createPurchaseReceipt(Request $request): Response
    {
        $id = (new InventoryService())->createPurchaseReceipt(
            (string) $request->input('supplier_name', ''),
            $request->input('note'),
            (array) $request->input('items', []),
            Auth::id()
        );
        return Response::json(['success' => true, 'receipt_id' => $id], 201);
    }

    public function confirmPurchaseReceipt(Request $request): Response
    {
        (new InventoryService())->confirmPurchaseReceipt((int) $request->param('id'), Auth::id());
        return Response::json(['success' => true]);
    }

    public function updateOrderStatus(Request $request): Response
    {
        $order = (new OrderService())->updateStatus(
            (string) $request->param('code'),
            (string) $request->input('status', ''),
            Auth::id(),
            $request->input('note')
        );
        return Response::json(['success' => true, 'data' => $order]);
    }

    public function exportOrderStock(Request $request): Response
    {
        $code = (string) $request->param('code');
        $order = (new OrderRepository())->findByCode($code);
        if (!$order) {
            return Response::json(['success' => false, 'error' => 'Không tìm thấy đơn hàng.'], 404);
        }
        (new InventoryService())->consumeReservationForExport((int) $order['id'], Auth::id());
        return Response::json(['success' => true]);
    }

    public function createShipment(Request $request): Response
    {
        $res = (new ShippingService())->createShipmentForOrder((string) $request->param('code'), Auth::id());
        return Response::json(['success' => true, 'data' => $res], 201);
    }

    public function resolveReconciliation(Request $request): Response
    {
        (new PaymentService())->resolveReconciliation(
            (int) $request->param('id'),
            (string) $request->input('decision', ''),
            (string) $request->input('note', ''),
            Auth::id()
        );
        return Response::json(['success' => true]);
    }

    public function inspectReturn(Request $request): Response
    {
        (new ReturnService())->staffInspect(
            (int) $request->param('id'),
            (array) $request->input('items', []),
            (string) $request->input('staff_note', ''),
            Auth::id()
        );
        return Response::json(['success' => true]);
    }

    public function approveReturn(Request $request): Response
    {
        (new ReturnService())->approveOrReject(
            (int) $request->param('id'),
            (string) $request->input('decision', 'approved'),
            $request->input('note'),
            Auth::id(),
            (array) $request->input('resolutions', [])
        );
        return Response::json(['success' => true]);
    }

    public function approveRefund(Request $request): Response
    {
        $refund = (new ReturnService())->approveRefund(
            (int) $request->param('id'),
            (float) $request->input('amount', 0),
            $request->input('idempotency_key'),
            $request->input('note'),
            Auth::id()
        );
        return Response::json(['success' => true, 'data' => $refund]);
    }

    public function createCoupon(Request $request): Response
    {
        $id = (new CouponService())->createCoupon($request->all(), Auth::id());
        return Response::json(['success' => true, 'coupon_id' => $id], 201);
    }

    public function createTaxRate(Request $request): Response
    {
        $id = (new TaxService())->createTaxRate(
            (string) $request->input('name', ''),
            (float) $request->input('rate', 0),
            !empty($request->input('is_inclusive')),
            Auth::id()
        );
        return Response::json(['success' => true, 'tax_rate_id' => $id], 201);
    }

    public function updateRolePermissions(Request $request): Response
    {
        (new AuthService())->updateRolePermissions((int) $request->param('id'), (array) $request->input('permissions', []), Auth::id());
        return Response::json(['success' => true]);
    }

    public function reports(Request $request): Response
    {
        $from = (string) ($request->query('from') ?? gmdate('Y-m-d', strtotime('-30 days')));
        $to = (string) ($request->query('to') ?? gmdate('Y-m-d'));
        $data = (new ReportService())->getOverview($from, $to, Auth::can('report.full'));
        return Response::json(['success' => true, 'data' => $data]);
    }

    public function staffChatReply(Request $request): Response
    {
        $msgId = (new ChatService())->replyAsStaff(Auth::id(), (int) $request->param('id'), (string) $request->input('content', ''));
        return Response::json(['success' => true, 'message_id' => $msgId], 201);
    }
}
