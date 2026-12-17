<?php

declare(strict_types=1);

return [
    'webhook_secret' => $_ENV['SHIPPING_WEBHOOK_SECRET'] ?? '',
    'api_key' => $_ENV['SHIPPING_API_KEY'] ?? '',
    'default_timeout_seconds' => 10,
    'max_retries' => 2,
];
