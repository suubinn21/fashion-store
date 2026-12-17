<?php

declare(strict_types=1);

namespace App\Core;

class Logger
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'password_confirmation',
        'secret',
        'hash_secret',
        'secret_key',
        'webhook_secret',
        'access_key',
        'api_key',
        'token',
        'vnp_SecureHash',
        'signature',
    ];

    public static function info(string $message, array $context = [], string $channel = 'app'): void
    {
        self::write('INFO', $message, $context, $channel);
    }

    public static function warning(string $message, array $context = [], string $channel = 'app'): void
    {
        self::write('WARNING', $message, $context, $channel);
    }

    public static function error(string $message, array $context = [], string $channel = 'app'): void
    {
        self::write('ERROR', $message, $context, $channel);
    }

    public static function security(string $message, array $context = []): void
    {
        self::write('SECURITY', $message, $context, 'security');
    }

    public static function sanitize(array $data): array
    {
        $clean = [];
        foreach ($data as $k => $v) {
            $lower = strtolower((string) $k);
            $isSensitive = false;
            foreach (self::SENSITIVE_KEYS as $needle) {
                if (str_contains($lower, strtolower($needle))) {
                    $isSensitive = true;
                    break;
                }
            }
            if ($isSensitive) {
                $clean[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $clean[$k] = self::sanitize($v);
            } else {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }

    private static function write(string $level, string $message, array $context, string $channel): void
    {
        $dir = __DIR__ . '/../../storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/' . preg_replace('/[^a-z0-9_-]/i', '', $channel) . '.log';
        $entry = [
            'ts' => gmdate('Y-m-d\TH:i:s\Z'),
            'level' => $level,
            'message' => $message,
            'context' => self::sanitize($context),
        ];
        @file_put_contents($file, json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
