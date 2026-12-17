<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class RoleRepository
{
    public function findByName(string $name): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM roles WHERE name = ? LIMIT 1");
        $stmt->execute([$name]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM roles WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function allRoles(): array
    {
        return Database::connection()->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
    }

    public function allPermissions(): array
    {
        return Database::connection()->query("SELECT * FROM permissions ORDER BY module ASC, id ASC")->fetchAll();
    }

    public function getRolePermissionCodes(int $roleId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT p.code
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = ?"
        );
        $stmt->execute([$roleId]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function syncRolePermissions(int $roleId, array $permissionCodes): void
    {
        $pdo = Database::connection();
        $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleId]);
        if (empty($permissionCodes)) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($permissionCodes), '?'));
        $stmt = $pdo->prepare("SELECT id FROM permissions WHERE code IN ({$placeholders})");
        $stmt->execute(array_values($permissionCodes));
        $permIds = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        $ins = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
        foreach ($permIds as $pid) {
            $ins->execute([$roleId, (int) $pid]);
        }
    }
}
