<?php

declare(strict_types=1);

use App\Controllers\Admin\AdminController;
use App\Controllers\Customer\AccountController;
use App\Controllers\Customer\AuthController;
use App\Controllers\Customer\CartCheckoutController;
use App\Controllers\Customer\HomeController;
use App\Controllers\Staff\StaffController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RateLimitMiddleware;
use App\Middleware\RoleAreaMiddleware;

// Public Storefront
$router->get('/', [HomeController::class, 'index']);
$router->get('/products', [HomeController::class, 'catalog']);
$router->get('/products/{slug}', [HomeController::class, 'productDetail']);

// Auth Web Routes
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], [[RateLimitMiddleware::class, 'auth'], CsrfMiddleware::class]);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register'], [[RateLimitMiddleware::class, 'auth'], CsrfMiddleware::class]);
$router->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class]);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'forgotPassword'], [[RateLimitMiddleware::class, 'auth'], CsrfMiddleware::class]);
$router->get('/reset-password', [AuthController::class, 'showResetPassword']);
$router->post('/reset-password', [AuthController::class, 'resetPassword'], [[RateLimitMiddleware::class, 'auth'], CsrfMiddleware::class]);

// Authenticated Customer Routes
$router->group(['middleware' => [AuthMiddleware::class]], function ($router) {
    $router->get('/cart', [CartCheckoutController::class, 'showCart']);
    $router->post('/cart/add', [CartCheckoutController::class, 'addToCart'], [CsrfMiddleware::class]);
    $router->post('/cart/items/{id}', [CartCheckoutController::class, 'updateCartItem'], [CsrfMiddleware::class]);
    $router->post('/cart/items/{id}/delete', [CartCheckoutController::class, 'removeCartItem'], [CsrfMiddleware::class]);

    $router->get('/checkout', [CartCheckoutController::class, 'showCheckout']);
    $router->post('/checkout', [CartCheckoutController::class, 'processCheckout'], [[RateLimitMiddleware::class, 'checkout'], CsrfMiddleware::class]);
    $router->get('/payment/sandbox/{reference}', [CartCheckoutController::class, 'showSandboxPayment']);
    $router->post('/payment/sandbox/{reference}/simulate', [CartCheckoutController::class, 'simulateSandboxCallback'], [CsrfMiddleware::class]);

    $router->post('/wishlist/toggle', [CartCheckoutController::class, 'toggleWishlist'], [CsrfMiddleware::class]);

    $router->get('/account', [AccountController::class, 'profile']);
    $router->get('/account/orders', [AccountController::class, 'orders']);
    $router->get('/account/orders/{code}', [AccountController::class, 'orderDetail']);
    $router->post('/account/orders/{code}/cancel', [AccountController::class, 'cancelOrder'], [CsrfMiddleware::class]);
    $router->get('/account/returns', [AccountController::class, 'returns']);
    $router->post('/account/returns', [AccountController::class, 'createReturn'], [CsrfMiddleware::class]);
    $router->get('/account/wishlist', [AccountController::class, 'wishlist']);
    $router->get('/account/addresses', [AccountController::class, 'addresses']);
    $router->post('/account/addresses', [AccountController::class, 'createAddress'], [CsrfMiddleware::class]);
    $router->post('/account/addresses/{id}/delete', [AccountController::class, 'deleteAddress'], [CsrfMiddleware::class]);
    $router->get('/account/loyalty', [AccountController::class, 'loyalty']);
    $router->post('/account/reviews', [AccountController::class, 'submitReview'], [CsrfMiddleware::class]);
    $router->get('/account/chat', [AccountController::class, 'chat']);
    $router->post('/account/chat', [AccountController::class, 'sendChat'], [CsrfMiddleware::class]);
});

// Admin Portal (strictly admin role + granular permissions)
$router->group(['prefix' => '/admin', 'middleware' => [AuthMiddleware::class, [RoleAreaMiddleware::class, 'admin']]], function ($router) {
    $router->get('/', [AdminController::class, 'dashboard'], [[PermissionMiddleware::class, 'report.view']]);
    $router->get('/categories', [AdminController::class, 'categories'], [[PermissionMiddleware::class, 'product.view']]);
    $router->post('/categories', [AdminController::class, 'storeCategory'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'product.create']]);
    $router->post('/brands', [AdminController::class, 'storeBrand'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'product.create']]);

    $router->get('/products', [AdminController::class, 'products'], [[PermissionMiddleware::class, 'product.view']]);
    $router->get('/products/create', [AdminController::class, 'createProductForm'], [[PermissionMiddleware::class, 'product.create']]);
    $router->post('/products', [AdminController::class, 'storeProduct'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'product.create']]);
    $router->get('/products/{id}/edit', [AdminController::class, 'editProductForm'], [[PermissionMiddleware::class, 'product.update']]);
    $router->post('/products/{id}', [AdminController::class, 'updateProduct'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'product.update']]);
    $router->post('/products/{id}/variants', [AdminController::class, 'storeVariant'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'product.create']]);

    $router->get('/inventory', [AdminController::class, 'inventory'], [[PermissionMiddleware::class, 'inventory.view']]);
    $router->post('/inventory/adjust', [AdminController::class, 'adjustInventory'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'inventory.adjust']]);
    $router->get('/purchase-receipts', [AdminController::class, 'purchaseReceipts'], [[PermissionMiddleware::class, 'inventory.view']]);
    $router->post('/purchase-receipts', [AdminController::class, 'createPurchaseReceipt'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'inventory.import']]);
    $router->post('/purchase-receipts/{id}/confirm', [AdminController::class, 'confirmPurchaseReceipt'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'inventory.import']]);

    $router->get('/orders', [AdminController::class, 'orders'], [[PermissionMiddleware::class, 'order.view']]);
    $router->get('/orders/{code}', [AdminController::class, 'orderDetail'], [[PermissionMiddleware::class, 'order.view']]);
    $router->post('/orders/{code}/status', [AdminController::class, 'updateOrderStatus'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'order.update']]);
    $router->post('/orders/{code}/export-stock', [AdminController::class, 'exportOrderStock'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'order.export_stock']]);
    $router->post('/orders/{code}/shipment', [AdminController::class, 'createShipment'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'order.update']]);

    $router->get('/payments', [AdminController::class, 'payments'], [[PermissionMiddleware::class, 'system.manage']]);
    $router->post('/payments/{id}/reconcile', [AdminController::class, 'resolveReconciliation'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'system.manage']]);

    $router->get('/coupons', [AdminController::class, 'coupons'], [[PermissionMiddleware::class, 'coupon.manage']]);
    $router->post('/coupons', [AdminController::class, 'storeCoupon'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'coupon.manage']]);
    $router->post('/coupons/{id}/toggle', [AdminController::class, 'toggleCoupon'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'coupon.manage']]);

    $router->get('/returns', [AdminController::class, 'returns'], [[PermissionMiddleware::class, 'return.view']]);
    $router->get('/returns/{id}', [AdminController::class, 'returnDetail'], [[PermissionMiddleware::class, 'return.view']]);
    $router->post('/returns/{id}/decide', [AdminController::class, 'approveReturn'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'return.approve']]);
    $router->post('/returns/{id}/refund', [AdminController::class, 'approveRefund'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'refund.approve']]);

    $router->get('/taxes', [AdminController::class, 'taxes'], [[PermissionMiddleware::class, 'system.manage']]);
    $router->post('/taxes', [AdminController::class, 'storeTax'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'system.manage']]);

    $router->get('/staff', [AdminController::class, 'staff'], [[PermissionMiddleware::class, 'staff.manage']]);
    $router->post('/staff', [AdminController::class, 'storeStaff'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'staff.manage']]);
    $router->post('/staff/roles/{id}/permissions', [AdminController::class, 'updateRolePermissions'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'staff.manage']]);
    $router->post('/staff/users/{id}/role', [AdminController::class, 'updateUserRole'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'staff.manage']]);

    $router->get('/reports', [AdminController::class, 'reports'], [[PermissionMiddleware::class, 'report.full']]);
    $router->get('/settings', [AdminController::class, 'settings'], [[PermissionMiddleware::class, 'system.manage']]);
    $router->post('/settings', [AdminController::class, 'updateSettings'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'system.manage']]);
    $router->get('/audit-logs', [AdminController::class, 'auditLogs'], [[PermissionMiddleware::class, 'system.manage']]);
});

// Staff / Cashier Portal (admin or cashier role + granular permission checks)
$router->group(['prefix' => '/staff', 'middleware' => [AuthMiddleware::class, [RoleAreaMiddleware::class, ['admin', 'cashier']]]], function ($router) {
    $router->get('/', [StaffController::class, 'dashboard'], [[PermissionMiddleware::class, 'order.view']]);
    $router->get('/orders', [StaffController::class, 'orders'], [[PermissionMiddleware::class, 'order.view']]);
    $router->get('/orders/{code}', [StaffController::class, 'orderDetail'], [[PermissionMiddleware::class, 'order.view']]);
    $router->post('/orders/{code}/status', [StaffController::class, 'updateOrderStatus'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'order.update']]);
    $router->get('/customers', [StaffController::class, 'customers'], [[PermissionMiddleware::class, 'order.view']]);
    $router->get('/inventory', [StaffController::class, 'inventory'], [[PermissionMiddleware::class, 'inventory.view']]);
    $router->get('/returns', [StaffController::class, 'returns'], [[PermissionMiddleware::class, 'return.view']]);
    $router->post('/returns/{id}/inspect', [StaffController::class, 'inspectReturn'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'return.view']]);
    $router->get('/chat', [StaffController::class, 'chat'], [[PermissionMiddleware::class, 'chat.reply']]);
    $router->post('/chat/reply', [StaffController::class, 'replyChat'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'chat.reply']]);
});
