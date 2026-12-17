<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

class Database
{
    private static ?PDO $pdo = null;
    private static ?string $currentDb = null;

    public static function connection(?string $dbOverride = null): PDO
    {
        $config = require __DIR__ . '/../../config/database.php';
        $dbName = $dbOverride ?? $config['database'];

        if (self::$pdo !== null && self::$currentDb === $dbName) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $dbName,
            $config['charset']
        );

        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");

        self::$pdo = $pdo;
        self::$currentDb = $dbName;

        return self::$pdo;
    }

    public static function reset(): void
    {
        self::$pdo = null;
        self::$currentDb = null;
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $nested = $pdo->inTransaction();

        if (!$nested) {
            $pdo->beginTransaction();
        } else {
            $savepoint = 'sp_' . bin2hex(random_bytes(4));
            $pdo->exec("SAVEPOINT {$savepoint}");
        }

        try {
            $result = $callback($pdo);
            if (!$nested) {
                $pdo->commit();
            } else {
                $pdo->exec("RELEASE SAVEPOINT {$savepoint}");
            }
            return $result;
        } catch (Throwable $e) {
            if (!$nested) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } else {
                $pdo->exec("ROLLBACK TO SAVEPOINT {$savepoint}");
            }
            throw $e;
        }
    }
}
