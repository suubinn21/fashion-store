<?php

declare(strict_types=1);

namespace App\Core;

class Auth
{
    private static ?array $cachedUser = null;
    private static bool $loaded = false;

    public static function id(): ?int
    {
        $id = Session::get('auth_user_id');
        return is_numeric($id) ? (int) $id : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cachedUser;
        }
        self::$loaded = true;

        $id = self::id();
        if ($id === null) {
            self::$cachedUser = null;
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT u.id, u.role_id, u.full_name, u.email, u.phone, u.status, u.created_at,
                    r.name AS role_name, r.display_name AS role_display_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        if (!$user || $user['status'] !== 'active') {
            self::$cachedUser = null;
            Session::forget('auth_user_id');
            return null;
        }

        $permStmt = $pdo->prepare(
            "SELECT p.code
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = ?"
        );
        $permStmt->execute([(int) $user['role_id']]);
        $user['permissions'] = $permStmt->fetchAll(\PDO::FETCH_COLUMN);

        self::$cachedUser = $user;
        return self::$cachedUser;
    }

    public static function loginUser(int $userId): void
    {
        Session::regenerate();
        Session::set('auth_user_id', $userId);
        self::clearCache();
    }

    public static function logout(): void
    {
        self::clearCache();
        Session::destroy();
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user['role_name'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isStaff(): bool
    {
        return in_array(self::role(), ['admin', 'cashier'], true);
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        return in_array($permission, $user['permissions'] ?? [], true);
    }

    public static function clearCache(): void
    {
        self::$cachedUser = null;
        self::$loaded = false;
    }
}
