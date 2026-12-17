<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class UserRepository
{
    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT u.*, r.name AS role_name, r.display_name AS role_display_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT u.*, r.name AS role_name, r.display_name AS role_display_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE LOWER(u.email) = LOWER(?) LIMIT 1"
        );
        $stmt->execute([trim($email)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByPhone(string $phone): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT u.*, r.name AS role_name, r.display_name AS role_display_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.phone = ? LIMIT 1"
        );
        $stmt->execute([$phone]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByIdentifier(string $identifier): ?array
    {
        $trimmed = trim($identifier);
        $stmt = Database::connection()->prepare(
            "SELECT u.*, r.name AS role_name, r.display_name AS role_display_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE LOWER(u.email) = LOWER(?) OR u.phone = ? LIMIT 1"
        );
        $stmt->execute([$trimmed, $trimmed]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO users (role_id, full_name, email, phone, password_hash, status)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int) $data['role_id'],
            $data['full_name'],
            $data['email'] ?: null,
            $data['phone'] ?: null,
            $data['password_hash'],
            $data['status'] ?? 'active',
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function updateProfile(int $userId, string $fullName, ?string $phone): void
    {
        $stmt = Database::connection()->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
        $stmt->execute([$fullName, $phone ?: null, $userId]);
    }

    public function updateRoleAndStatus(int $userId, int $roleId, string $status): void
    {
        $stmt = Database::connection()->prepare("UPDATE users SET role_id = ?, status = ? WHERE id = ?");
        $stmt->execute([$roleId, $status, $userId]);
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $stmt = Database::connection()->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$passwordHash, $userId]);
    }

    public function listByRoles(array $roleNames, ?string $search = null): array
    {
        $placeholders = implode(',', array_fill(0, count($roleNames), '?'));
        $params = $roleNames;
        $sql = "SELECT u.id, u.role_id, u.full_name, u.email, u.phone, u.status, u.created_at,
                       r.name AS role_name, r.display_name AS role_display_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE r.name IN ({$placeholders})";

        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= " ORDER BY u.id DESC";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listAddresses(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function findAddress(int $addressId, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM user_addresses WHERE id = ? AND user_id = ? LIMIT 1"
        );
        $stmt->execute([$addressId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createAddress(int $userId, array $data): int
    {
        $pdo = Database::connection();
        if (!empty($data['is_default'])) {
            $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
        }
        $stmt = $pdo->prepare(
            "INSERT INTO user_addresses (user_id, recipient_name, phone, province_code, province_name, district_code, district_name, ward_code, ward_name, address_detail, is_default)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $userId,
            $data['recipient_name'],
            $data['phone'],
            $data['province_code'] ?? '79',
            $data['province_name'] ?? '',
            $data['district_code'] ?? null,
            $data['district_name'] ?? null,
            $data['ward_code'] ?? '00001',
            $data['ward_name'] ?? '',
            $data['address_detail'],
            !empty($data['is_default']) ? 1 : 0,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function deleteAddress(int $addressId, int $userId): void
    {
        $stmt = Database::connection()->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?");
        $stmt->execute([$addressId, $userId]);
    }

    public function createPasswordReset(int $userId, string $tokenHash, string $expiresAt): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)"
        );
        $stmt->execute([$userId, $tokenHash, $expiresAt]);
    }

    public function findValidPasswordReset(string $tokenHash): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()
             LIMIT 1"
        );
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markPasswordResetUsed(int $id): void
    {
        Database::connection()->prepare("UPDATE password_resets SET used_at = UTC_TIMESTAMP() WHERE id = ?")->execute([$id]);
    }
}
