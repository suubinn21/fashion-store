<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Env;
use App\Services\OrderService;

Env::load(__DIR__ . '/../.env');

$userId = (int) ($argv[1] ?? 0);
$variantId = (int) ($argv[2] ?? 0);
$syncEpoch = (float) ($argv[3] ?? 0.0);

if ($syncEpoch > 0) {
    while (microtime(true) < $syncEpoch) {
        usleep(1000);
    }
}

try {
    $order = (new OrderService())->checkout($userId, [
        'recipient_name' => 'Concurrent Buyer ' . $userId,
        'recipient_phone' => '0901111222',
        'shipping_address' => '123 Test Street, District 1, HCMC',
        'shipping_provider_code' => 'ghn_sandbox',
        'payment_method' => 'cod',
        'items' => [['variant_id' => $variantId, 'quantity' => 1]],
    ]);
    echo "SUCCESS:" . $order['order_code'] . "\n";
    exit(0);
} catch (Throwable $e) {
    echo "FAILED:" . $e->getMessage() . "\n";
    exit(1);
}
