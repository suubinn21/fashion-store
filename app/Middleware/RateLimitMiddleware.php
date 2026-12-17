<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;

class RateLimitMiddleware
{
    private string $bucket;

    public function __construct(string $bucket = 'api')
    {
        $this->bucket = $bucket;
    }

    public function handle(Request $request, callable $next): Response
    {
        $security = require __DIR__ . '/../../config/security.php';
        $rule = $security['rate_limits'][$this->bucket] ?? ['max' => 120, 'window' => 60];

        if (!RateLimiter::allow($this->bucket, $request->ip(), $rule['max'], $rule['window'])) {
            return Response::abort($request, 429, 'Quá nhiều yêu cầu. Vui lòng thử lại sau ít phút.');
        }

        return $next($request);
    }
}
