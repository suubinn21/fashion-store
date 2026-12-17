<?php

declare(strict_types=1);

return [
    'sandbox_simulator' => filter_var($_ENV['PAYMENT_SANDBOX_SIMULATOR'] ?? true, FILTER_VALIDATE_BOOLEAN),
    'vnpay' => [
        'tmn_code' => $_ENV['VNPAY_TMN_CODE'] ?? '',
        'hash_secret' => $_ENV['VNPAY_HASH_SECRET'] ?? '',
        'endpoint' => $_ENV['VNPAY_ENDPOINT'] ?? 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
    ],
    'momo' => [
        'partner_code' => $_ENV['MOMO_PARTNER_CODE'] ?? '',
        'access_key' => $_ENV['MOMO_ACCESS_KEY'] ?? '',
        'secret_key' => $_ENV['MOMO_SECRET_KEY'] ?? '',
        'endpoint' => $_ENV['MOMO_ENDPOINT'] ?? 'https://test-payment.momo.vn/v2/gateway/api/create',
    ],
    'bank' => [
        'bank_code' => $_ENV['BANK_CODE'] ?? 'MB',
        'account_number' => $_ENV['BANK_ACCOUNT_NUMBER'] ?? '',
        'account_name' => $_ENV['BANK_ACCOUNT_NAME'] ?? '',
        'webhook_secret' => $_ENV['BANK_WEBHOOK_SECRET'] ?? '',
    ],
];
