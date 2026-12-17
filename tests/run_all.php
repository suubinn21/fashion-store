<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Integrations\BankTransferAdapter;
use App\Integrations\MomoAdapter;
use App\Integrations\StandardShippingAdapter;
use App\Integrations\VnpayAdapter;
use App\Repositories\InventoryRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\CatalogService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ReturnService;
use App\Services\ReviewService;
use App\Services\ShippingService;
use App\Services\TaxService;

Env::load(__DIR__ . '/../.env');
$dbCfg = require __DIR__ . '/../config/database.php';
$testDb = $dbCfg['test_database'];

putenv("DB_DATABASE={$testDb}");
$_ENV['DB_DATABASE'] = $testDb;
$_SERVER['DB_DATABASE'] = $testDb;

$rootDir = dirname(__DIR__);
echo "=== Preparing clean test database: {$testDb} ===\n";
exec("php " . escapeshellarg($rootDir . '/database/migrate.php') . " --fresh --db=" . escapeshellarg($testDb) . " 2>&1", $migOut, $migCode);
if ($migCode !== 0) {
    fwrite(STDERR, implode("\n", $migOut) . "\n");
    exit(1);
}
exec("php " . escapeshellarg($rootDir . '/database/seeds/seed.php') . " --db=" . escapeshellarg($testDb) . " 2>&1", $seedOut, $seedCode);
if ($seedCode !== 0) {
    fwrite(STDERR, implode("\n", $seedOut) . "\n");
    exit(1);
}

Database::reset();
$pdo = Database::connection($testDb);

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

function buildRouter(): Router
{
    $router = new Router();
    require dirname(__DIR__) . '/routes/web.php';
    require dirname(__DIR__) . '/routes/api.php';
    return $router;
}

function dispatchAs(?int $userId, string $method, string $uri, array $body = [], array $headers = [], string $rawBody = ''): \App\Core\Response
{
    $_SESSION = [];
    Auth::clearCache();
    if ($userId !== null) {
        Session::set('auth_user_id', $userId);
    }
    $csrf = Csrf::token();
    if (!isset($headers['x-csrf-token']) && !isset($body['_csrf'])) {
        $body['_csrf'] = $csrf;
    }
    $req = new Request($method, $uri, [], $body, $headers, $rawBody);
    return buildRouter()->dispatch($req);
}

$authSvc = new AuthService();
$catalogSvc = new CatalogService();
$invSvc = new InventoryService();
$orderSvc = new OrderService();
$paySvc = new PaymentService();
$shipSvc = new ShippingService();
$retSvc = new ReturnService();
$taxSvc = new TaxService();
$revSvc = new ReviewService();
$userRepo = new UserRepository();
$prodRepo = new ProductRepository();
$orderRepo = new OrderRepository();
$invRepo = new InventoryRepository();

$adminUser = $userRepo->findByEmail('admin@fashionstore.vn');
$staffUser = $userRepo->findByEmail('staff@fashionstore.vn');
$cust1 = $userRepo->findByEmail('minh.nguyen@example.com');
$cust2 = $userRepo->findByEmail('linh.tran@example.com');

// TC-001: Valid registration creates Customer & hashes password + prevents role escalation (BR-003)
$newCust = $authSvc->register([
    'full_name' => 'Phạm Test Customer',
    'email' => 'tc001@example.com',
    'phone' => '0912345001',
    'password' => 'Secret@123',
    'role_id' => 3, // Attempt escalation to admin
    'role' => 'admin',
]);
assertTrue(
    $newCust['role_name'] === 'customer' && password_verify('Secret@123', $newCust['password_hash']),
    'TC-001: Valid registration creates customer role with hashed password and ignores client role escalation'
);

// TC-002: Duplicate email/phone rejected
$dupCaught = false;
try {
    $authSvc->register(['full_name' => 'Dup', 'email' => 'tc001@example.com', 'phone' => '0999888777', 'password' => '123456']);
} catch (Throwable) {
    $dupCaught = true;
}
$dupPhoneCaught = false;
try {
    $authSvc->register(['full_name' => 'Dup Phone', 'email' => 'tc002_other@example.com', 'phone' => '0912345001', 'password' => '123456']);
} catch (Throwable) {
    $dupPhoneCaught = true;
}
assertTrue($dupCaught && $dupPhoneCaught, 'TC-002: Duplicate email and duplicate phone are both rejected');

// TC-003: Customer accessing Admin portal & Admin API is denied (403)
$rAdminPage = dispatchAs((int) $cust1['id'], 'GET', '/admin');
$rAdminApi = dispatchAs((int) $cust1['id'], 'POST', '/api/admin/coupons', ['code' => 'HACK']);
assertTrue($rAdminPage->status() === 403 && $rAdminApi->status() === 403, 'TC-003: Customer access to /admin and /api/admin/* denied with HTTP 403');

// TC-004: Cashier denied refund.approve & inventory.adjust, security log recorded
$beforeSecCount = (int) $pdo->query("SELECT COUNT(*) FROM activity_logs WHERE action = 'security.permission_denied'")->fetchColumn();
$rCashierRefund = dispatchAs((int) $staffUser['id'], 'POST', '/api/staff/returns/1/refund', ['amount' => 100000]);
$rCashierAdjust = dispatchAs((int) $staffUser['id'], 'POST', '/api/staff/inventory/adjust', ['variant_id' => 1, 'delta' => 5, 'reason' => 'test']);
$afterSecCount = (int) $pdo->query("SELECT COUNT(*) FROM activity_logs WHERE action = 'security.permission_denied'")->fetchColumn();
assertTrue(
    $rCashierRefund->status() === 403 && $rCashierAdjust->status() === 403 && ($afterSecCount - $beforeSecCount) >= 2,
    'TC-004: Cashier denied refund.approve & inventory.adjust with HTTP 403 and security audit logs written'
);

// TC-005: Duplicate SKU and duplicate (product_id, size_id, color_id) rejected
$dupSkuCaught = false;
try {
    $catalogSvc->createVariant(1, ['sku' => 'FS-TEE-BLK-M', 'size_id' => 4, 'color_id' => 2, 'price' => 350000], (int) $adminUser['id']);
} catch (Throwable) {
    $dupSkuCaught = true;
}
$dupComboCaught = false;
try {
    $catalogSvc->createVariant(1, ['sku' => 'FS-TEE-UNIQUE-999', 'size_id' => 2, 'color_id' => 1, 'price' => 350000], (int) $adminUser['id']);
} catch (Throwable) {
    $dupComboCaught = true;
}
assertTrue($dupSkuCaught && $dupComboCaught, 'TC-005: Duplicate SKU and duplicate product+size+color combination rejected');

// TC-006: Out-of-stock variant blocked at checkout
$zeroVid = $catalogSvc->createVariant(1, [
    'sku' => 'FS-OOS-TEST-01',
    'size_id' => 4,
    'color_id' => 3,
    'price' => 399000,
    'cost_price' => 200000,
    'initial_stock' => 0,
], (int) $adminUser['id']);
$oosCaught = false;
try {
    $orderSvc->checkout((int) $cust1['id'], [
        'recipient_name' => 'Buyer',
        'recipient_phone' => '0901234567',
        'shipping_address' => 'HCMC',
        'payment_method' => 'cod',
        'shipping_provider_code' => 'ghn_sandbox',
        'items' => [['variant_id' => $zeroVid, 'quantity' => 1]],
    ]);
} catch (Throwable) {
    $oosCaught = true;
}
assertTrue($oosCaught, 'TC-006: Checkout of out-of-stock variant is rejected cleanly');

// TC-007: Real 2-process concurrent checkout of last 1 SKU unit
$lastUnitVid = $catalogSvc->createVariant(1, [
    'sku' => 'FS-LAST-UNIT-01',
    'size_id' => 5,
    'color_id' => 5,
    'price' => 450000,
    'cost_price' => 200000,
    'initial_stock' => 1,
], (int) $adminUser['id']);

$syncTime = microtime(true) + 0.4;
$workerScript = escapeshellarg($rootDir . '/tests/concurrent_checkout_worker.php');
$cmd1 = "DB_DATABASE=" . escapeshellarg($testDb) . " php {$workerScript} " . (int) $cust1['id'] . " {$lastUnitVid} {$syncTime}";
$cmd2 = "DB_DATABASE=" . escapeshellarg($testDb) . " php {$workerScript} " . (int) $cust2['id'] . " {$lastUnitVid} {$syncTime}";

$p1 = proc_open($cmd1, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes1);
$p2 = proc_open($cmd2, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes2);
$out1 = stream_get_contents($pipes1[1]);
$out2 = stream_get_contents($pipes2[1]);
fclose($pipes1[1]);
fclose($pipes1[2]);
fclose($pipes2[1]);
fclose($pipes2[2]);
$rc1 = proc_close($p1);
$rc2 = proc_close($p2);

$invAfterConc = $pdo->query("SELECT on_hand, reserved FROM inventory WHERE variant_id = {$lastUnitVid}")->fetch();
$successCount = ($rc1 === 0 ? 1 : 0) + ($rc2 === 0 ? 1 : 0);
assertTrue(
    $successCount === 1 && (int) $invAfterConc['on_hand'] === 1 && (int) $invAfterConc['reserved'] === 1,
    "TC-007: Real 2-process concurrent checkout of last 1 SKU yields exactly 1 success, 1 rejection (on_hand=1, reserved=1)"
);

// TC-008: Cancel active reservation releases once (and repeat cancel is idempotent)
$concOrderCode = str_contains($out1, 'SUCCESS:') ? trim(substr($out1, strpos($out1, 'SUCCESS:') + 8)) : trim(substr($out2, strpos($out2, 'SUCCESS:') + 8));
$concOrderCode = strtok($concOrderCode, "\r\n");
$orderSvc->cancelOrder($concOrderCode, (int) $adminUser['id'], 'Test cancel release', true);
$invAfterCancel1 = $pdo->query("SELECT on_hand, reserved FROM inventory WHERE variant_id = {$lastUnitVid}")->fetch();
$orderSvc->cancelOrder($concOrderCode, (int) $adminUser['id'], 'Repeat cancel', true);
$invAfterCancel2 = $pdo->query("SELECT on_hand, reserved FROM inventory WHERE variant_id = {$lastUnitVid}")->fetch();
$resStatus = $pdo->query("SELECT status FROM stock_reservations WHERE variant_id = {$lastUnitVid} ORDER BY id DESC LIMIT 1")->fetchColumn();
assertTrue(
    (int) $invAfterCancel1['reserved'] === 0 && (int) $invAfterCancel2['reserved'] === 0 && $resStatus === 'released',
    'TC-008: Cancelling active reservation releases stock exactly once and repeat cancel is idempotent'
);

// BR-018: Server-side total recalculation ignores client-spoofed prices
$v1 = $prodRepo->findVariantById(1);
$spoofOrder = $orderSvc->checkout((int) $cust1['id'], [
    'recipient_name' => 'Minh',
    'recipient_phone' => '0901234567',
    'shipping_address' => 'HCMC',
    'shipping_provider_code' => 'ghn_sandbox',
    'payment_method' => 'vnpay',
    'items' => [['variant_id' => 1, 'quantity' => 1, 'price' => 1, 'unit_price' => 1]],
    'subtotal' => 1,
    'discount_amount' => 999999,
    'total_amount' => 1,
]);
assertTrue(
    abs((float) $spoofOrder['subtotal'] - (float) $v1['price']) < 0.01
        && abs((float) $spoofOrder['total_amount'] - ((float) $v1['price'] + 30000.0)) < 0.01,
    'BR-018: Checkout ignores spoofed client prices/discounts/totals and computes authoritatively on server'
);

// TC-009 & TC-010: Payment webhook signature/amount rejection & idempotent repeat delivery
$vnpAdapter = new VnpayAdapter();
$badSigPayload = [
    'vnp_TxnRef' => $spoofOrder['payment']['transaction_reference'],
    'vnp_Amount' => (int) round((float) $spoofOrder['total_amount'] * 100),
    'vnp_TransactionNo' => 'VNPBAD1',
    'vnp_ResponseCode' => '00',
    'vnp_TransactionStatus' => '00',
    'vnp_SecureHash' => 'invalid_hash_value',
];
$badSigRejected = false;
try {
    $paySvc->handleWebhook('vnpay', $badSigPayload, [], '');
} catch (Throwable) {
    $badSigRejected = true;
}

$wrongAmtPayload = [
    'vnp_TxnRef' => $spoofOrder['payment']['transaction_reference'],
    'vnp_Amount' => 100000, // 1000 VND != real total
    'vnp_TransactionNo' => 'VNPWRONG1',
    'vnp_ResponseCode' => '00',
    'vnp_TransactionStatus' => '00',
];
$wrongAmtPayload['vnp_SecureHash'] = $vnpAdapter->signParams($wrongAmtPayload);
$wrongAmtRejected = false;
try {
    $paySvc->handleWebhook('vnpay', $wrongAmtPayload, [], '');
} catch (Throwable) {
    $wrongAmtRejected = true;
}
$orderAfterBad = $orderRepo->findByCode($spoofOrder['order_code']);
assertTrue(
    $badSigRejected && $wrongAmtRejected && $orderAfterBad['payment_status'] === 'pending',
    'TC-010: Webhook with invalid signature or mismatched amount is rejected and order remains pending'
);

$validVnpPayload = [
    'vnp_TxnRef' => $spoofOrder['payment']['transaction_reference'],
    'vnp_Amount' => (int) round((float) $spoofOrder['total_amount'] * 100),
    'vnp_TransactionNo' => 'VNPOK9901',
    'vnp_ResponseCode' => '00',
    'vnp_TransactionStatus' => '00',
];
$validVnpPayload['vnp_SecureHash'] = $vnpAdapter->signParams($validVnpPayload);
$wRes1 = $paySvc->handleWebhook('vnpay', $validVnpPayload, [], '');
$wRes2 = $paySvc->handleWebhook('vnpay', $validVnpPayload, [], '');
$txCount = (int) $pdo->query("SELECT COUNT(*) FROM payment_transactions WHERE payment_id = " . (int) $spoofOrder['payment']['id'] . " AND status = 'success'")->fetchColumn();
assertTrue(
    !empty($wRes1['success']) && empty($wRes1['idempotent']) && !empty($wRes2['idempotent']) && $txCount === 1,
    'TC-009: Repeated valid payment webhook is handled idempotently with only 1 success transaction recorded'
);

// TC-011: COD checkout starts as unpaid / pending
$codOrder = $orderSvc->checkout((int) $cust1['id'], [
    'recipient_name' => 'Minh COD',
    'recipient_phone' => '0901234567',
    'shipping_address' => 'HCMC',
    'shipping_provider_code' => 'ghtk_sandbox',
    'payment_method' => 'cod',
    'items' => [['variant_id' => 2, 'quantity' => 1]],
]);
assertTrue(
    $codOrder['payment_status'] === 'unpaid' && $codOrder['payment']['status'] === 'pending',
    'TC-011: COD checkout creates order with payment_status=unpaid and payment.status=pending'
);

// TC-012: Bank transfer underpayment enters reconciliation queue, NOT marked paid
$bankOrder = $orderSvc->checkout((int) $cust1['id'], [
    'recipient_name' => 'Minh Bank',
    'recipient_phone' => '0901234567',
    'shipping_address' => 'HCMC',
    'shipping_provider_code' => 'ghn_sandbox',
    'payment_method' => 'bank_transfer',
    'items' => [['variant_id' => 2, 'quantity' => 1]],
]);
$bankAdapter = new BankTransferAdapter();
$bankCfg = (require $rootDir . '/config/payments.php')['bank'];
$underPayload = [
    'event_id' => 'BNK-UNDER-' . time(),
    'bank_transaction_id' => 'FT-UNDER-001',
    'account_number' => $bankCfg['account_number'],
    'amount' => (float) $bankOrder['total_amount'] - 40000.0,
    'transaction_reference' => $bankOrder['payment']['transaction_reference'],
    'order_code' => $bankOrder['order_code'],
    'transfer_content' => 'FS ' . $bankOrder['order_code'],
];
$underRaw = json_encode($underPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$underSig = $bankAdapter->signRawBody($underRaw);
$reconRes = $paySvc->handleWebhook('bank_transfer', $underPayload, ['x-webhook-signature' => $underSig], $underRaw);
$bankOrderAfter = $orderRepo->findByCode($bankOrder['order_code']);
assertTrue(
    !empty($reconRes['reconciliation_required']) && $bankOrderAfter['payment_status'] === 'reconciliation_required' && $bankOrderAfter['payment']['status'] === 'reconciliation_required',
    'TC-012: Underpaid bank transfer webhook enters reconciliation_required queue instead of marking paid'
);

// TC-013: Changing VAT tax rate preserves historical order_item_taxes snapshots
$oldOrderId = (int) $spoofOrder['id'];
$oldSnapBefore = $pdo->query("SELECT oit.tax_name_snapshot, oit.rate_snapshot, oit.tax_amount FROM order_item_taxes oit INNER JOIN order_items oi ON oi.id = oit.order_item_id WHERE oi.order_id = {$oldOrderId}")->fetch();
$taxSvc->createTaxRate('VAT 8% Mới', 8.00, false, (int) $adminUser['id']);
$oldSnapAfter = $pdo->query("SELECT oit.tax_name_snapshot, oit.rate_snapshot, oit.tax_amount FROM order_item_taxes oit INNER JOIN order_items oi ON oi.id = oit.order_item_id WHERE oi.order_id = {$oldOrderId}")->fetch();
assertTrue(
    $oldSnapBefore === $oldSnapAfter && (float) $oldSnapAfter['rate_snapshot'] === 10.00,
    'TC-013: Changing active VAT rate does not mutate existing order VAT snapshots'
);

// TC-014: Expired coupon rejected
$expCouponCaught = false;
try {
    $orderSvc->checkout((int) $cust1['id'], [
        'recipient_name' => 'Minh',
        'recipient_phone' => '0901234567',
        'shipping_address' => 'HCMC',
        'shipping_provider_code' => 'ghn_sandbox',
        'payment_method' => 'cod',
        'coupon_code' => 'EXPIRED50',
        'items' => [['variant_id' => 2, 'quantity' => 1]],
    ]);
} catch (Throwable) {
    $expCouponCaught = true;
}
assertTrue($expCouponCaught, 'TC-014: Expired coupon EXPIRED50 is rejected at checkout');

// TC-015: Review without valid purchase is rejected; verified buyer review succeeds
$unpurchasedCaught = false;
try {
    $revSvc->submitReview((int) $cust2['id'], 1, null, 5, 'Fake review without buying');
} catch (Throwable) {
    $unpurchasedCaught = true;
}
$revId = $revSvc->submitReview((int) $cust1['id'], 3, null, 5, 'Quần cargo chất nhẹ mặc cực thoải mái!');
assertTrue($unpurchasedCaught && $revId > 0, 'TC-015: Unpurchased review rejected; verified delivered order item review accepted');

// TC-016: End-to-end Export -> Ship Webhook -> Deliver -> Return -> Inspect -> Approve+Restock -> Refund -> Loyalty Reverse + Audit Log
$invSvc->consumeReservationForExport((int) $spoofOrder['id'], (int) $adminUser['id']);
$ship = $shipSvc->createShipmentForOrder($spoofOrder['order_code'], (int) $adminUser['id']);
$shipAdapter = new StandardShippingAdapter();
$shipDeliverPayload = [
    'event_id' => 'SHIP-DELIV-' . time(),
    'tracking_code' => $ship['tracking_code'],
    'status' => 'delivered',
    'description' => 'Giao hàng thành công cho khách',
    'cod_collected' => false,
];
$shipRaw = json_encode($shipDeliverPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$shipSvc->handleWebhook($shipDeliverPayload, ['x-webhook-signature' => $shipAdapter->signRawBody($shipRaw)], $shipRaw);
$orderSvc->updateStatus($spoofOrder['order_code'], 'completed', (int) $adminUser['id'], 'Hoàn tất đơn');

$spoofOrderReloaded = $orderRepo->findByCode($spoofOrder['order_code']);
$spoofItemId = (int) $spoofOrderReloaded['items'][0]['id'];
$spoofVid = (int) $spoofOrderReloaded['items'][0]['variant_id'];
$stockBeforeReturn = (int) $pdo->query("SELECT on_hand FROM inventory WHERE variant_id = {$spoofVid}")->fetchColumn();
$loyaltyBeforeReturn = (int) $pdo->query("SELECT points_balance FROM loyalty_accounts WHERE user_id = " . (int) $cust1['id'])->fetchColumn();

$retId = $retSvc->createReturnRequest((int) $cust1['id'], $spoofOrder['order_code'], 'Đổi ý trả hàng nguyên tem', [
    ['order_item_id' => $spoofItemId, 'quantity' => 1],
]);
$retObj = (new \App\Repositories\ReturnRepository())->findById($retId);
$retItemId = (int) $retObj['items'][0]['id'];
$retSvc->staffInspect($retId, [$retItemId => ['condition' => 'nguyên tem mác', 'resolution' => 'restock']], 'Đạt chuẩn nhập kho', (int) $staffUser['id']);
$retSvc->approveOrReject($retId, 'approved', 'Duyệt nhập kho và hoàn tiền', (int) $adminUser['id'], [$retItemId => 'restock']);
$refundRes = $retSvc->approveRefund($retId, (float) $spoofOrderReloaded['total_amount'], 'idem-ret-' . $retId, 'Hoàn full', (int) $adminUser['id']);

$stockAfterReturn = (int) $pdo->query("SELECT on_hand FROM inventory WHERE variant_id = {$spoofVid}")->fetchColumn();
$loyaltyAfterReturn = (int) $pdo->query("SELECT points_balance FROM loyalty_accounts WHERE user_id = " . (int) $cust1['id'])->fetchColumn();
$refundAuditExists = (int) $pdo->query("SELECT COUNT(*) FROM activity_logs WHERE action = 'refund.approve' AND entity_id = " . (int) $refundRes['id'])->fetchColumn() > 0;

assertTrue(
    $stockAfterReturn === $stockBeforeReturn + 1
        && $loyaltyAfterReturn < $loyaltyBeforeReturn
        && $refundAuditExists,
    'TC-016: Full return, staff inspect, restock, refund approval, loyalty reversal, and audit log passed'
);

// TC-017: Inventory adjustment creates stock_movements + activity_logs; Draft receipt does NOT increase stock until confirmed
$beforeOnHand = (int) $pdo->query("SELECT on_hand FROM inventory WHERE variant_id = 2")->fetchColumn();
$prId = $invSvc->createPurchaseReceipt('NCC Test', 'Test draft receipt', [['variant_id' => 2, 'quantity' => 5, 'unit_cost' => 150000]], (int) $adminUser['id']);
$onHandDraft = (int) $pdo->query("SELECT on_hand FROM inventory WHERE variant_id = 2")->fetchColumn();
$invSvc->confirmPurchaseReceipt($prId, (int) $adminUser['id']);
$onHandConfirmed = (int) $pdo->query("SELECT on_hand FROM inventory WHERE variant_id = 2")->fetchColumn();
$adjRes = $invSvc->adjustStock(2, -2, 'Kiểm kê thiếu 2 chiếc', (int) $adminUser['id']);
$adjMovCount = (int) $pdo->query("SELECT COUNT(*) FROM stock_movements WHERE id = " . (int) $adjRes['movement_id'] . " AND movement_type = 'adjustment' AND created_by = " . (int) $adminUser['id'])->fetchColumn();

assertTrue(
    $onHandDraft === $beforeOnHand
        && $onHandConfirmed === $beforeOnHand + 5
        && $adjRes['after'] === $onHandConfirmed - 2
        && $adjMovCount === 1,
    'TC-017: Draft receipt keeps stock unchanged until confirmed; stock adjustment records stock_movements and actor'
);

// TC-018: Backup & Restore verification
$backupFile = $rootDir . '/storage/backups/test_backup_' . time() . '.sql.gz';
$restoreDb = 'fashion_store_restore_test';
exec("bash " . escapeshellarg($rootDir . '/scripts/backup.sh') . " " . escapeshellarg($testDb) . " " . escapeshellarg($backupFile) . " 2>&1", $bOut, $bCode);
exec("bash " . escapeshellarg($rootDir . '/scripts/restore.sh') . " " . escapeshellarg($backupFile) . " " . escapeshellarg($restoreDb) . " 2>&1", $rOut, $rCode);

$restorePdo = Database::connection($restoreDb);
$restoredTables = count($restorePdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN));
$restoredOrders = (int) $restorePdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$origOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

$pdo->exec("DROP DATABASE IF EXISTS `{$restoreDb}`");
@unlink($backupFile);

assertTrue(
    $bCode === 0 && $rCode === 0 && $restoredTables === 49 && $restoredOrders === $origOrders,
    "TC-018: Backup and restore succeeded cleanly into clean DB ({$restoredTables} tables, {$restoredOrders} orders verified)"
);

echo "\n=======================================================\n";
echo "RESULT: {$passed} PASSED, {$failed} FAILED\n";
echo "=======================================================\n";
exit($failed > 0 ? 1 : 0);
