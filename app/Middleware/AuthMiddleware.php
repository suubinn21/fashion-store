<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class AuthMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return Response::json(['success' => false, 'error' => 'Vui lòng đăng nhập để tiếp tục.'], 401);
            }
            Session::flash('error', 'Vui lòng đăng nhập để truy cập trang này.');
            return Response::redirect('/login?redirect=' . urlencode($request->path()));
        }
        return $next($request);
    }
}
