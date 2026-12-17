<?php

declare(strict_types=1);

return [
    'session_lifetime_minutes' => (int) ($_ENV['SESSION_LIFETIME'] ?? 120),
    'session_secure' => filter_var($_ENV['SESSION_SECURE'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'password_reset_ttl_minutes' => 30,
    'rate_limits' => [
        'auth' => ['max' => 20, 'window' => 60],
        'api' => ['max' => 120, 'window' => 60],
        'checkout' => ['max' => 30, 'window' => 60],
    ],
];
