<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\CouponRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReturnRepository;
use App\Repositories\RoleRepository;
use App\Repositories\SystemRepository;
use App\Repositories\TaxRepository;
use App\Repositories\UserRepository;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\CatalogService;
use App\Services\CouponService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Services\ReturnService;
use App\Services\ShippingService;
use App\Services\TaxService;

class AdminController
{
    public function dashboard(Request $request): Response
    {
        $from = gmdate('Y-m-d', strtotime('-30 days'));
        $to = gmdate('Y-m-d');
        $report = (new ReportService())->getOverview($from, $to, true);
        $recentOrders = array_slice((new OrderRepository())->listAll(), 0, 8);
        $reconciliations = (new PaymentRepository())->listPayments('reconciliation_required');

        return Response::view('admin/dashboard', [
            'pageTitle' => 'Tổng quan quản trị — Fashion Store',
            'report' => $report,
            'recentOrders' => $recentOrders,
            'reconciliations' => $reconciliations,
        ], 'layouts/admin');
    }

    public function categories(Request $request): Response
    {
        $repo = new ProductRepository();
        return Response::view('admin/categories', [
            'pageTitle' => 'Quản lý danh mục — Fashion Store',
            'categories' => $repo->listCategories(),
            'brands' => $repo->listBrands(),
        ], 'layouts/admin');
    }

    public function storeCategory(Request $request): Response
    {
        try {
            (new CatalogService())->createCategory($request->all(), Auth::id());
            Session::flash('success', 'Đã tạo danh mục mới.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/categories');
    }

    public function storeBrand(Request $request): Response
    {
        try {
            (new CatalogService())->createBrand($request->all(), Auth::id());
            Session::flash('success', 'Đã tạo thương hiệu mới.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/categories');
    }

    public function products(Request $request): Response
    {
        $q = $request->query('q');
        $products = (new ProductRepository())->listAllForAdmin($q);
        return Response::view('admin/products', [
            'pageTitle' => 'Quản lý sản phẩm — Fashion Store',
            'products' => $products,
            'q' => $q,
        ], 'layouts/admin');
    }

    public function createProductForm(Request $request): Response
    {
        $repo = new ProductRepository();
        return Response::view('admin/product_form', [
            'pageTitle' => 'Thêm sản phẩm mới — Fashion Store',
            'product' => null,
            'categories' => $repo->listCategories(),
            'brands' => $repo->listBrands(),
            'sizes' => $repo->listSizes(),
            'colors' => $repo->listColors(),
        ], 'layouts/admin');
    }

    public function storeProduct(Request $request): Response
    {
        try {
            $data = $request->all();
            if (!empty($data['sku'])) {
                $data['initial_variant'] = [
                    'sku' => $data['sku'],
                    'size_id' => $data['size_id'] ?? 0,
                    'color_id' => $data['color_id'] ?? 0,
                    'price' => $data['price'] ?? 0,
                    'cost_price' => $data['cost_price'] ?? 0,
                    'initial_stock' => $data['initial_stock'] ?? 10,
                ];
            }
            $id = (new CatalogService())->createProduct($data, Auth::id());
            Session::flash('success', 'Đã tạo sản phẩm mới thành công.');
            return Response::redirect('/admin/products/' . $id . '/edit');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/admin/products/create');
        }
    }

    public function editProductForm(Request $request): Response
    {
        $id = (int) $request->param('id');
        $repo = new ProductRepository();
        $product = $repo->findById($id);
        if (!$product) {
            return Response::abort($request, 404, 'Không tìm thấy sản phẩm.');
        }

        return Response::view('admin/product_form', [
            'pageTitle' => 'Chỉnh sửa: ' . $product['name'],
            'product' => $product,
            'categories' => $repo->listCategories(),
            'brands' => $repo->listBrands(),
            'sizes' => $repo->listSizes(),
            'colors' => $repo->listColors(),
        ], 'layouts/admin');
    }

    public function updateProduct(Request $request): Response
    {
        $id = (int) $request->param('id');
        try {
            (new CatalogService())->updateProduct($id, $request->all(), Auth::id());
            Session::flash('success', 'Đã cập nhật thông tin sản phẩm.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/products/' . $id . '/edit');
    }

    public function storeVariant(Request $request): Response
    {
        $id = (int) $request->param('id');
        try {
            (new CatalogService())->createVariant($id, $request->all(), Auth::id());
            Session::flash('success', 'Đã thêm biến thể SKU mới.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/products/' . $id . '/edit');
    }

    public function inventory(Request $request): Response
    {
        $invRepo = new InventoryRepository();
        $q = $request->query('q');
        $lowOnly = !empty($request->query('low_stock'));
        return Response::view('admin/inventory', [
            'pageTitle' => 'Quản lý tồn kho — Fashion Store',
            'inventory' => $invRepo->listInventory($q, $lowOnly),
            'movements' => $invRepo->listMovements(50),
            'q' => $q,
            'lowOnly' => $lowOnly,
        ], 'layouts/admin');
    }

    public function adjustInventory(Request $request): Response
    {
        try {
            (new InventoryService())->adjustStock(
                (int) $request->input('variant_id', 0),
                (int) $request->input('delta', 0),
                (string) $request->input('reason', ''),
                Auth::id()
            );
            Session::flash('success', 'Đã điều chỉnh tồn kho và ghi nhận sổ kho.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/inventory');
    }

    public function purchaseReceipts(Request $request): Response
    {
        $invRepo = new InventoryRepository();
        $variants = $invRepo->listInventory();
        return Response::view('admin/purchase_receipts', [
            'pageTitle' => 'Phiếu nhập kho — Fashion Store',
            'receipts' => $invRepo->listPurchaseReceipts(),
            'variants' => $variants,
        ], 'layouts/admin');
    }

    public function createPurchaseReceipt(Request $request): Response
    {
        try {
            $supplier = (string) $request->input('supplier_name', '');
            $note = (string) ($request->input('note') ?? '');
            $variantId = (int) $request->input('variant_id', 0);
            $qty = (int) $request->input('quantity', 0);
            $cost = (float) $request->input('unit_cost', 0);
            (new InventoryService())->createPurchaseReceipt($supplier, $note, [[
                'variant_id' => $variantId,
                'quantity' => $qty,
                'unit_cost' => $cost,
            ]], Auth::id());
            Session::flash('success', 'Đã tạo phiếu nhập kho nháp (chưa cộng tồn cho tới khi xác nhận).');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/purchase-receipts');
    }

    public function confirmPurchaseReceipt(Request $request): Response
    {
        try {
            (new InventoryService())->confirmPurchaseReceipt((int) $request->param('id'), Auth::id());
            Session::flash('success', 'Đã xác nhận phiếu nhập kho và cộng tồn kho.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/purchase-receipts');
    }

    public function orders(Request $request): Response
    {
        $filters = $request->query();
        $orders = (new OrderRepository())->listAll($filters);
        return Response::view('admin/orders', [
            'pageTitle' => 'Quản lý đơn hàng — Fashion Store',
            'orders' => $orders,
            'filters' => $filters,
        ], 'layouts/admin');
    }

    public function orderDetail(Request $request): Response
    {
        $code = (string) $request->param('code');
        $order = (new OrderRepository())->findByCode($code);
        if (!$order) {
            return Response::abort($request, 404, 'Không tìm thấy đơn hàng.');
        }
        return Response::view('admin/order_detail', [
            'pageTitle' => 'Đơn hàng ' . $order['order_code'] . ' — Admin',
            'order' => $order,
        ], 'layouts/admin');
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
        return Response::redirect('/admin/orders/' . urlencode($code));
    }

    public function exportOrderStock(Request $request): Response
    {
        $code = (string) $request->param('code');
        $order = (new OrderRepository())->findByCode($code);
        if (!$order) {
            return Response::abort($request, 404, 'Không tìm thấy đơn hàng.');
        }
        try {
            (new InventoryService())->consumeReservationForExport((int) $order['id'], Auth::id());
            Session::flash('success', 'Đã xuất kho thực tế và tiêu thụ giữ chỗ tồn kho.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/orders/' . urlencode($code));
    }

    public function createShipment(Request $request): Response
    {
        $code = (string) $request->param('code');
        try {
            $res = (new ShippingService())->createShipmentForOrder($code, Auth::id());
            Session::flash('success', 'Đã tạo vận đơn thành công: ' . $res['tracking_code']);
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/orders/' . urlencode($code));
    }

    public function payments(Request $request): Response
    {
        $status = $request->query('status');
        $payments = (new PaymentRepository())->listPayments($status);
        return Response::view('admin/payments', [
            'pageTitle' => 'Thanh toán & Đối soát — Fashion Store',
            'payments' => $payments,
            'statusFilter' => $status,
        ], 'layouts/admin');
    }

    public function resolveReconciliation(Request $request): Response
    {
        try {
            (new PaymentService())->resolveReconciliation(
                (int) $request->param('id'),
                (string) $request->input('decision', ''),
                (string) ($request->input('note') ?? 'Admin đối soát thủ công'),
                Auth::id()
            );
            Session::flash('success', 'Đã xử lý đối soát giao dịch.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/payments');
    }

    public function coupons(Request $request): Response
    {
        return Response::view('admin/coupons', [
            'pageTitle' => 'Quản lý mã giảm giá — Fashion Store',
            'coupons' => (new CouponRepository())->listAll(),
        ], 'layouts/admin');
    }

    public function storeCoupon(Request $request): Response
    {
        try {
            (new CouponService())->createCoupon($request->all(), Auth::id());
            Session::flash('success', 'Đã tạo mã giảm giá mới.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/coupons');
    }

    public function toggleCoupon(Request $request): Response
    {
        (new CouponRepository())->toggleStatus((int) $request->param('id'));
        Session::flash('success', 'Đã cập nhật trạng thái mã giảm giá.');
        return Response::redirect('/admin/coupons');
    }

    public function returns(Request $request): Response
    {
        return Response::view('admin/returns', [
            'pageTitle' => 'Đổi trả & Hoàn tiền — Fashion Store',
            'returns' => (new ReturnRepository())->listAll(),
        ], 'layouts/admin');
    }

    public function returnDetail(Request $request): Response
    {
        $req = (new ReturnRepository())->findById((int) $request->param('id'));
        if (!$req) {
            return Response::abort($request, 404, 'Không tìm thấy yêu cầu đổi trả.');
        }
        return Response::view('admin/return_detail', [
            'pageTitle' => 'Yêu cầu ' . $req['request_code'],
            'ret' => $req,
        ], 'layouts/admin');
    }

    public function approveReturn(Request $request): Response
    {
        $id = (int) $request->param('id');
        try {
            (new ReturnService())->approveOrReject(
                $id,
                (string) $request->input('decision', 'approved'),
                $request->input('note'),
                Auth::id(),
                (array) $request->input('resolutions', [])
            );
            Session::flash('success', 'Đã cập nhật quyết định yêu cầu đổi trả.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/returns/' . $id);
    }

    public function approveRefund(Request $request): Response
    {
        $id = (int) $request->param('id');
        try {
            $refund = (new ReturnService())->approveRefund(
                $id,
                (float) $request->input('amount', 0),
                $request->input('idempotency_key'),
                $request->input('note'),
                Auth::id()
            );
            Session::flash('success', 'Đã duyệt hoàn tiền ' . $refund['refund_code'] . ' (' . vnd($refund['amount']) . ').');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/returns/' . $id);
    }

    public function taxes(Request $request): Response
    {
        return Response::view('admin/taxes', [
            'pageTitle' => 'Chính sách thuế VAT — Fashion Store',
            'taxes' => (new TaxRepository())->listAll(),
        ], 'layouts/admin');
    }

    public function storeTax(Request $request): Response
    {
        try {
            (new TaxService())->createTaxRate(
                (string) $request->input('name', ''),
                (float) $request->input('rate', 0),
                !empty($request->input('is_inclusive')),
                Auth::id()
            );
            Session::flash('success', 'Đã kích hoạt chính sách thuế VAT mới (không ảnh hưởng đơn hàng cũ).');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/taxes');
    }

    public function staff(Request $request): Response
    {
        $rolesRepo = new RoleRepository();
        $roles = $rolesRepo->allRoles();
        $rolePerms = [];
        foreach ($roles as $r) {
            $rolePerms[(int) $r['id']] = $rolesRepo->getRolePermissionCodes((int) $r['id']);
        }
        return Response::view('admin/staff', [
            'pageTitle' => 'Nhân viên & Phân quyền RBAC — Fashion Store',
            'staffUsers' => (new UserRepository())->listByRoles(['admin', 'cashier']),
            'roles' => $roles,
            'permissions' => $rolesRepo->allPermissions(),
            'rolePerms' => $rolePerms,
        ], 'layouts/admin');
    }

    public function storeStaff(Request $request): Response
    {
        try {
            (new AuthService())->createStaffAccount($request->all(), Auth::id());
            Session::flash('success', 'Đã tạo tài khoản nhân viên mới.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/staff');
    }

    public function updateRolePermissions(Request $request): Response
    {
        try {
            (new AuthService())->updateRolePermissions((int) $request->param('id'), (array) $request->input('permissions', []), Auth::id());
            Session::flash('success', 'Đã cập nhật ma trận quyền RBAC và ghi nhật ký bảo mật.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/staff');
    }

    public function updateUserRole(Request $request): Response
    {
        try {
            (new AuthService())->updateUserRoleAndStatus(
                (int) $request->param('id'),
                (int) $request->input('role_id', 0),
                (string) $request->input('status', 'active'),
                Auth::id()
            );
            Session::flash('success', 'Đã cập nhật vai trò và trạng thái nhân viên.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/staff');
    }

    public function reports(Request $request): Response
    {
        $from = (string) ($request->query('from') ?? gmdate('Y-m-d', strtotime('-30 days')));
        $to = (string) ($request->query('to') ?? gmdate('Y-m-d'));
        $report = (new ReportService())->getOverview($from, $to, true);
        return Response::view('admin/reports', [
            'pageTitle' => 'Báo cáo & Phân tích kinh doanh — Fashion Store',
            'report' => $report,
        ], 'layouts/admin');
    }

    public function settings(Request $request): Response
    {
        return Response::view('admin/settings', [
            'pageTitle' => 'Cấu hình cửa hàng — Fashion Store',
            'settings' => (new SystemRepository())->listSettingsRows(),
        ], 'layouts/admin');
    }

    public function updateSettings(Request $request): Response
    {
        $sys = new SystemRepository();
        $before = $sys->getAllSettings();
        $allowedKeys = ['store_name', 'store_hotline', 'store_email', 'store_address', 'reservation_ttl_minutes', 'return_window_days', 'loyalty_earn_unit', 'loyalty_redeem_value', 'loyalty_max_redeem_percent'];
        foreach ($allowedKeys as $key) {
            $val = $request->input($key);
            if ($val !== null) {
                $sys->setSetting($key, trim((string) $val));
            }
        }
        (new AuditService())->log(Auth::id(), 'settings.update', 'settings', null, $before, $sys->getAllSettings());
        Session::flash('success', 'Đã lưu cấu hình cửa hàng.');
        return Response::redirect('/admin/settings');
    }

    public function auditLogs(Request $request): Response
    {
        return Response::view('admin/audit_logs', [
            'pageTitle' => 'Nhật ký hoạt động & Bảo mật — Fashion Store',
            'logs' => (new SystemRepository())->listActivityLogs(120),
        ], 'layouts/admin');
    }
}
