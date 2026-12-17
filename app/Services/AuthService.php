<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Validator;
use App\Repositories\LoyaltyRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;

class AuthService
{
    private UserRepository $users;
    private RoleRepository $roles;
    private LoyaltyRepository $loyalty;
    private AuditService $audit;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->roles = new RoleRepository();
        $this->loyalty = new LoyaltyRepository();
        $this->audit = new AuditService();
    }

    public function register(array $data): array
    {
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = Validator::normalizePhone($data['phone'] ?? null);
        $password = (string) ($data['password'] ?? '');

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors['full_name'] = 'Họ tên phải có ít nhất 2 ký tự.';
        }
        if ($email === '' && ($phone === null || $phone === '')) {
            $errors['email'] = 'Vui lòng cung cấp Email hoặc Số điện thoại.';
        }
        if ($email !== '' && !Validator::isValidEmail($email)) {
            $errors['email'] = 'Địa chỉ email không hợp lệ.';
        }
        if ($phone !== null && $phone !== '' && !Validator::isValidPhone($phone)) {
            $errors['phone'] = 'Số điện thoại Việt Nam không hợp lệ.';
        }
        if (strlen($password) < 6) {
            $errors['password'] = 'Mật khẩu phải có tối thiểu 6 ký tự.';
        }
        if (!empty($errors)) {
            throw new AppException('Thông tin đăng ký chưa hợp lệ.', 422, $errors);
        }

        if ($email !== '' && $this->users->findByEmail($email) !== null) {
            throw new AppException('Email đã được đăng ký trong hệ thống.', 409, ['email' => 'Email đã tồn tại.']);
        }
        if ($phone !== null && $phone !== '' && $this->users->findByPhone($phone) !== null) {
            throw new AppException('Số điện thoại đã được đăng ký trong hệ thống.', 409, ['phone' => 'Số điện thoại đã tồn tại.']);
        }

        // BR-003: Always force customer role regardless of any client input
        $customerRole = $this->roles->findByName('customer');
        if (!$customerRole) {
            throw new AppException('Vai trò mặc định customer chưa được cấu hình.', 500);
        }

        $userId = Database::transaction(function () use ($customerRole, $fullName, $email, $phone, $password): int {
            $uid = $this->users->create([
                'role_id' => (int) $customerRole['id'],
                'full_name' => $fullName,
                'email' => $email !== '' ? strtolower($email) : null,
                'phone' => $phone ?: null,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'status' => 'active',
            ]);
            Database::connection()->prepare("INSERT INTO wishlists (user_id) VALUES (?)")->execute([$uid]);
            $this->loyalty->getOrCreateAccount($uid);
            return $uid;
        });

        $this->audit->log($userId, 'auth.register', 'user', $userId, null, [
            'role' => 'customer',
            'email' => $email !== '' ? strtolower($email) : null,
        ]);

        return $this->users->findById($userId);
    }

    public function login(string $identifier, string $password): array
    {
        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            throw new AppException('Vui lòng nhập tài khoản và mật khẩu.', 422);
        }

        $user = $this->users->findByIdentifier($identifier);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Logger::security('login_failed', ['identifier' => $identifier, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            throw new AppException('Email/Số điện thoại hoặc mật khẩu không chính xác.', 401);
        }

        if ($user['status'] !== 'active') {
            throw new AppException('Tài khoản của bạn hiện đang bị khóa hoặc tạm ngừng hoạt động.', 403);
        }

        Auth::loginUser((int) $user['id']);
        $this->audit->log((int) $user['id'], 'auth.login', 'user', (int) $user['id']);

        return $this->users->findById((int) $user['id']);
    }

    public function requestPasswordReset(string $email): void
    {
        $email = trim($email);
        if (!Validator::isValidEmail($email)) {
            return; // Non-enumerating
        }
        $user = $this->users->findByEmail($email);
        if (!$user || $user['status'] !== 'active') {
            return; // Non-enumerating per FR-AUTH-003
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 1800);
        $this->users->createPasswordReset((int) $user['id'], $tokenHash, $expiresAt);

        $app = require __DIR__ . '/../../config/app.php';
        $resetUrl = $app['url'] . '/reset-password?token=' . urlencode($rawToken);
        Logger::info('password_reset_requested', [
            'user_id' => $user['id'],
            'reset_url_sandbox' => $resetUrl,
        ], 'mail');
    }

    public function resetPassword(string $rawToken, string $newPassword): void
    {
        if (strlen($newPassword) < 6) {
            throw new AppException('Mật khẩu mới phải có tối thiểu 6 ký tự.', 422);
        }
        $tokenHash = hash('sha256', trim($rawToken));
        $reset = $this->users->findValidPasswordReset($tokenHash);
        if (!$reset) {
            throw new AppException('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.', 400);
        }

        Database::transaction(function () use ($reset, $newPassword): void {
            $this->users->updatePassword((int) $reset['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
            $this->users->markPasswordResetUsed((int) $reset['id']);
        });

        $this->audit->log((int) $reset['user_id'], 'auth.password_reset', 'user', (int) $reset['user_id']);
    }

    public function updateRolePermissions(int $roleId, array $permissionCodes, int $actorId): void
    {
        $role = $this->roles->findById($roleId);
        if (!$role) {
            throw new AppException('Không tìm thấy vai trò.', 404);
        }
        $before = $this->roles->getRolePermissionCodes($roleId);

        Database::transaction(function () use ($roleId, $permissionCodes): void {
            $this->roles->syncRolePermissions($roleId, $permissionCodes);
        });

        $after = $this->roles->getRolePermissionCodes($roleId);
        Auth::clearCache();
        $this->audit->log($actorId, 'rbac.update_role_permissions', 'role', $roleId, ['permissions' => $before], ['permissions' => $after]);
    }

    public function createStaffAccount(array $data, int $actorId): int
    {
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = Validator::normalizePhone($data['phone'] ?? null);
        $password = (string) ($data['password'] ?? '');
        $roleId = (int) ($data['role_id'] ?? 0);

        if ($fullName === '' || !Validator::isValidEmail($email) || strlen($password) < 6) {
            throw new AppException('Thông tin nhân viên không hợp lệ.', 422);
        }
        $role = $this->roles->findById($roleId);
        if (!$role || !in_array($role['name'], ['admin', 'cashier'], true)) {
            throw new AppException('Vai trò nhân viên không hợp lệ.', 422);
        }
        if ($this->users->findByEmail($email)) {
            throw new AppException('Email đã được sử dụng.', 409);
        }

        $uid = Database::transaction(function () use ($roleId, $fullName, $email, $phone, $password): int {
            $id = $this->users->create([
                'role_id' => $roleId,
                'full_name' => $fullName,
                'email' => strtolower($email),
                'phone' => $phone,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'status' => 'active',
            ]);
            $this->loyalty->getOrCreateAccount($id);
            return $id;
        });

        $this->audit->log($actorId, 'staff.create', 'user', $uid, null, ['role_id' => $roleId, 'email' => strtolower($email)]);
        return $uid;
    }

    public function updateUserRoleAndStatus(int $targetUserId, int $roleId, string $status, int $actorId): void
    {
        $target = $this->users->findById($targetUserId);
        $role = $this->roles->findById($roleId);
        if (!$target || !$role) {
            throw new AppException('Tài khoản hoặc vai trò không tồn tại.', 404);
        }
        if (!in_array($status, ['active', 'inactive', 'locked'], true)) {
            throw new AppException('Trạng thái tài khoản không hợp lệ.', 422);
        }

        $before = ['role_id' => (int) $target['role_id'], 'status' => $target['status']];
        $this->users->updateRoleAndStatus($targetUserId, $roleId, $status);
        Auth::clearCache();
        $this->audit->log($actorId, 'staff.update_role_status', 'user', $targetUserId, $before, ['role_id' => $roleId, 'status' => $status]);
    }
}
