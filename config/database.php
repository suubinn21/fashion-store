<?php

declare(strict_types=1);

return [
    'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
    'port' => (int) ($_ENV['DB_PORT'] ?? 3306),
    'database' => $_ENV['DB_DATABASE'] ?? 'fashion_store',
    'test_database' => $_ENV['DB_TEST_DATABASE'] ?? 'fashion_store_test',
    'username' => $_ENV['DB_USERNAME'] ?? 'fashion_user',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'charset' => 'utf8mb4',
];
