<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;

class PermissionMiddleware
{
    private string $permission;

    public function __construct(string $permission)
    {
        $this->permission = $permission;
    }

    public function handle(Request $request, callable $next): Response
    {
        $user = Auth::user();
        if ($user === null) {
            if ($request->expectsJson()) {
                return Response::json(['success' => false, 'error' => 'Chưa xác thực.'], 401);
            }
            return Response::redirect('/login');
        }

        if (!Auth::can($this->permission)) {
            Logger::security('permission_denied', [
                'user_id' => $user['id'],
                'role' => $user['role_name'],
                'permission' => $this->permission,
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            try {
                $stmt = Database::connection()->prepare(
                    "INSERT INTO activity_logs (actor_id, action, entity_type, entity_id, after_data, ip_address)
                     VALUES (?, 'security.permission_denied', 'permission', NULL, ?, ?)"
                );
                $stmt->execute([
                    (int) $user['id'],
                    json_encode(['permission' => $this->permission, 'path' => $request->path(), 'role' => $user['role_name']]),
                    $request->ip(),
                ]);
            } catch (\Throwable) {
            }

            return Response::abort($request, 403, 'Thiếu quyền thực hiện thao tác: ' . $this->permission);
        }

        return $next($request);
    }
}
