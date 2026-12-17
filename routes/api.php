<?php

declare(strict_types=1);

use App\Controllers\Api\AdminApiController;
use App\Controllers\Api\ApiController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RateLimitMiddleware;
use App\Middleware\RoleAreaMiddleware;

// Health & Public REST API (SRS Section 8)
$router->get('/health', [ApiController::class, 'health']);

$router->post('/api/auth/register', [ApiController::class, 'register'], [[RateLimitMiddleware::class, 'auth']]);
$router->post('/api/auth/login', [ApiController::class, 'login'], [[RateLimitMiddleware::class, 'auth']]);
$router->post('/api/auth/logout', [ApiController::class, 'logout']);
$router->post('/api/auth/forgot-password', [ApiController::class, 'forgotPassword'], [[RateLimitMiddleware::class, 'auth']]);
$router->post('/api/auth/reset-password', [ApiController::class, 'resetPassword'], [[RateLimitMiddleware::class, 'auth']]);

$router->get('/api/products', [ApiController::class, 'products']);
$router->get('/api/products/{slug}', [ApiController::class, 'productDetail']);

// Provider-authenticated Webhooks & IPNs (HMAC verified; no CSRF cookie required)
$router->post('/api/payments/vnpay/ipn', [ApiController::class, 'vnpayIpn']);
$router->post('/api/payments/momo/ipn', [ApiController::class, 'momoIpn']);
$router->post('/api/payments/bank/webhook', [ApiController::class, 'bankWebhook']);
$router->post('/api/shipping/webhook', [ApiController::class, 'shippingWebhook']);

// Customer Authenticated APIs
$router->group(['prefix' => '/api', 'middleware' => [AuthMiddleware::class]], function ($router) {
    $router->get('/cart', [ApiController::class, 'getCart']);
    $router->post('/cart/items', [ApiController::class, 'addCartItem'], [CsrfMiddleware::class]);
    $router->put('/cart/items/{id}', [ApiController::class, 'updateCartItem'], [CsrfMiddleware::class]);
    $router->delete('/cart/items/{id}', [ApiController::class, 'deleteCartItem'], [CsrfMiddleware::class]);

    $router->post('/coupons/preview', [ApiController::class, 'previewCoupon'], [CsrfMiddleware::class]);
    $router->post('/checkout', [ApiController::class, 'checkout'], [[RateLimitMiddleware::class, 'checkout'], CsrfMiddleware::class]);
    $router->get('/orders/{code}', [ApiController::class, 'orderDetail']);
    $router->post('/orders/{code}/cancel', [ApiController::class, 'cancelOrder'], [CsrfMiddleware::class]);

    $router->post('/payments/vnpay/create', [ApiController::class, 'createVnpayPayment'], [CsrfMiddleware::class]);
    $router->post('/payments/momo/create', [ApiController::class, 'createMomoPayment'], [CsrfMiddleware::class]);
    $router->post('/payments/bank/create', [ApiController::class, 'createBankPayment'], [CsrfMiddleware::class]);

    $router->get('/account/loyalty', [ApiController::class, 'loyalty']);
    $router->post('/reviews', [ApiController::class, 'submitReview'], [CsrfMiddleware::class]);
    $router->post('/returns', [ApiController::class, 'submitReturn'], [CsrfMiddleware::class]);
    $router->get('/chat/messages', [ApiController::class, 'listChatMessages']);
    $router->post('/chat/messages', [ApiController::class, 'sendChatMessage'], [CsrfMiddleware::class]);
});

// Admin API (/api/admin/*)
$router->group(['prefix' => '/api/admin', 'middleware' => [AuthMiddleware::class, [RoleAreaMiddleware::class, 'admin']]], function ($router) {
    $router->post('/products', [AdminApiController::class, 'createProduct'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'product.create']]);
    $router->post('/products/{id}/variants', [AdminApiController::class, 'createVariant'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'product.create']]);
    $router->get('/inventory', [AdminApiController::class, 'inventoryList'], [[PermissionMiddleware::class, 'inventory.view']]);
    $router->post('/inventory/adjust', [AdminApiController::class, 'adjustInventory'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'inventory.adjust']]);
    $router->post('/purchase-receipts', [AdminApiController::class, 'createPurchaseReceipt'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'inventory.import']]);
    $router->post('/purchase-receipts/{id}/confirm', [AdminApiController::class, 'confirmPurchaseReceipt'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'inventory.import']]);
    $router->post('/orders/{code}/status', [AdminApiController::class, 'updateOrderStatus'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'order.update']]);
    $router->post('/orders/{code}/export-stock', [AdminApiController::class, 'exportOrderStock'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'order.export_stock']]);
    $router->post('/orders/{code}/shipment', [AdminApiController::class, 'createShipment'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'order.update']]);
    $router->post('/payments/{id}/reconcile', [AdminApiController::class, 'resolveReconciliation'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'system.manage']]);
    $router->post('/returns/{id}/decide', [AdminApiController::class, 'approveReturn'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'return.approve']]);
    $router->post('/returns/{id}/refund', [AdminApiController::class, 'approveRefund'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'refund.approve']]);
    $router->post('/coupons', [AdminApiController::class, 'createCoupon'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'coupon.manage']]);
    $router->post('/taxes', [AdminApiController::class, 'createTaxRate'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'system.manage']]);
    $router->post('/roles/{id}/permissions', [AdminApiController::class, 'updateRolePermissions'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'staff.manage']]);
    $router->get('/reports', [AdminApiController::class, 'reports'], [[PermissionMiddleware::class, 'report.full']]);
});

// Staff / Cashier API (/api/staff/*)
$router->group(['prefix' => '/api/staff', 'middleware' => [AuthMiddleware::class, [RoleAreaMiddleware::class, ['admin', 'cashier']]]], function ($router) {
    $router->get('/inventory', [AdminApiController::class, 'inventoryList'], [[PermissionMiddleware::class, 'inventory.view']]);
    $router->post('/inventory/adjust', [AdminApiController::class, 'adjustInventory'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'inventory.adjust']]);
    $router->post('/orders/{code}/status', [AdminApiController::class, 'updateOrderStatus'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'order.update']]);
    $router->post('/returns/{id}/inspect', [AdminApiController::class, 'inspectReturn'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'return.view']]);
    $router->post('/returns/{id}/approve', [AdminApiController::class, 'approveReturn'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'return.approve']]);
    $router->post('/returns/{id}/refund', [AdminApiController::class, 'approveRefund'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'refund.approve']]);
    $router->post('/chat/{id}/reply', [AdminApiController::class, 'staffChatReply'], [CsrfMiddleware::class, [PermissionMiddleware::class, 'chat.reply']]);
    $router->get('/reports', [AdminApiController::class, 'reports'], [[PermissionMiddleware::class, 'report.view']]);
});
