<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\AppException;
use App\Core\Env;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;

Env::load(__DIR__ . '/../.env');
Session::start();

$request = new Request();
$router = new Router();

require __DIR__ . '/../routes/web.php';
require __DIR__ . '/../routes/api.php';

try {
    $response = $router->dispatch($request);
} catch (AppException $e) {
    if ($request->expectsJson()) {
        $response = Response::json([
            'success' => false,
            'error' => $e->getMessage(),
            'errors' => $e->errors(),
        ], $e->statusCode());
    } else {
        Session::flash('error', $e->getMessage());
        $response = Response::abort($request, $e->statusCode(), $e->getMessage());
    }
} catch (Throwable $e) {
    Logger::error('unhandled_exception', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'path' => $request->path(),
    ]);
    $app = require __DIR__ . '/../config/app.php';
    $msg = $app['debug'] ? ($e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')') : 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
    $response = Response::abort($request, 500, $msg);
}

$response->send();
