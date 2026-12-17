<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class TaxRepository
{
    public function getActiveEffectiveRate(): ?array
    {
        $stmt = Database::connection()->query(
            "SELECT * FROM tax_rates
             WHERE is_active = 1
               AND effective_from <= UTC_TIMESTAMP()
               AND (effective_to IS NULL OR effective_to >= UTC_TIMESTAMP())
             ORDER BY effective_from DESC, id DESC
             LIMIT 1"
        );
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listAll(): array
    {
        return Database::connection()->query("SELECT * FROM tax_rates ORDER BY id DESC")->fetchAll();
    }

    public function create(string $name, float $rate, bool $isInclusive, string $effectiveFrom, ?string $effectiveTo = null): int
    {
        $pdo = Database::connection();
        $pdo->exec("UPDATE tax_rates SET is_active = 0 WHERE is_active = 1");
        $stmt = $pdo->prepare(
            "INSERT INTO tax_rates (name, rate, is_inclusive, effective_from, effective_to, is_active)
             VALUES (?, ?, ?, ?, ?, 1)"
        );
        $stmt->execute([$name, $rate, $isInclusive ? 1 : 0, $effectiveFrom, $effectiveTo]);
        return (int) $pdo->lastInsertId();
    }

    public function updateRate(int $id, string $name, float $rate, bool $isInclusive, bool $isActive): void
    {
        $pdo = Database::connection();
        if ($isActive) {
            $pdo->prepare("UPDATE tax_rates SET is_active = 0 WHERE id != ?")->execute([$id]);
        }
        $pdo->prepare("UPDATE tax_rates SET name = ?, rate = ?, is_inclusive = ?, is_active = ? WHERE id = ?")
            ->execute([$name, $rate, $isInclusive ? 1 : 0, $isActive ? 1 : 0, $id]);
    }
}
