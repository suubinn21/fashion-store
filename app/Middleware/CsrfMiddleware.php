<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class CsrfMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $candidate = $request->header('X-CSRF-Token') ?? $request->input('_csrf');
        if (!Csrf::verify(is_string($candidate) ? $candidate : null)) {
            Logger::security('csrf_mismatch', ['path' => $request->path(), 'ip' => $request->ip()]);
            if ($request->expectsJson()) {
                return Response::json(['success' => false, 'error' => 'Phiên làm việc không hợp lệ hoặc thiếu CSRF token.'], 419);
            }
            Session::flash('error', 'Phiên biểu mẫu đã hết hạn, vui lòng thử lại.');
            $back = $_SERVER['HTTP_REFERER'] ?? '/';
            return Response::redirect($back);
        }

        return $next($request);
    }
}
