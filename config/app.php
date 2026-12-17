<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'Fashion Store',
    'env' => $_ENV['APP_ENV'] ?? 'local',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim($_ENV['APP_URL'] ?? 'http://localhost:8080', '/'),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh',
    'reservation_ttl_minutes' => (int) ($_ENV['RESERVATION_TTL_MINUTES'] ?? 15),
    'return_window_days' => (int) ($_ENV['RETURN_WINDOW_DAYS'] ?? 7),
    'loyalty_earn_unit' => (int) ($_ENV['LOYALTY_EARN_UNIT'] ?? 10000),
    'loyalty_redeem_value' => (int) ($_ENV['LOYALTY_REDEEM_VALUE'] ?? 1000),
    'loyalty_max_redeem_percent' => (int) ($_ENV['LOYALTY_MAX_REDEEM_PERCENT'] ?? 50),
];
