<?php

declare(strict_types=1);

namespace App\Core;

class RateLimiter
{
    public static function allow(string $bucket, string $key, int $maxAttempts, int $windowSeconds): bool
    {
        if (PHP_SAPI === 'cli') {
            return true;
        }
        $dir = __DIR__ . '/../../storage/cache/ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/' . sha1($bucket . ':' . $key) . '.json';
        $now = time();

        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            return true;
        }
        flock($fp, LOCK_EX);
        $raw = stream_get_contents($fp);
        $timestamps = $raw ? json_decode($raw, true) : [];
        if (!is_array($timestamps)) {
            $timestamps = [];
        }
        $timestamps = array_values(array_filter($timestamps, static fn($t) => is_int($t) && ($now - $t) < $windowSeconds));

        if (count($timestamps) >= $maxAttempts) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }

        $timestamps[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($timestamps));
        flock($fp, LOCK_UN);
        fclose($fp);

        return true;
    }
}
