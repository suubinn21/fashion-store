<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;

class RoleAreaMiddleware
{
    private array $allowedRoles;

    public function __construct(string|array $allowedRoles)
    {
        $this->allowedRoles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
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

        if (!in_array($user['role_name'], $this->allowedRoles, true)) {
            Logger::security('role_area_denied', [
                'user_id' => $user['id'],
                'role' => $user['role_name'],
                'required_roles' => $this->allowedRoles,
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            try {
                $stmt = Database::connection()->prepare(
                    "INSERT INTO activity_logs (actor_id, action, entity_type, entity_id, after_data, ip_address)
                     VALUES (?, 'security.role_area_denied', 'route', NULL, ?, ?)"
                );
                $stmt->execute([
                    (int) $user['id'],
                    json_encode(['path' => $request->path(), 'role' => $user['role_name'], 'required' => $this->allowedRoles]),
                    $request->ip(),
                ]);
            } catch (\Throwable) {
            }

            return Response::abort($request, 403, 'Bạn không có quyền truy cập khu vực này.');
        }

        return $next($request);
    }
}
