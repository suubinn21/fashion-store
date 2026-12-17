<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];
    private array $groupStack = [];

    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    public function add(string $method, string $path, array|callable $handler, array $middleware = []): void
    {
        $prefix = '';
        $groupMiddleware = [];
        foreach ($this->groupStack as $group) {
            $prefix .= rtrim($group['prefix'] ?? '', '/');
            $groupMiddleware = array_merge($groupMiddleware, $group['middleware'] ?? []);
        }

        $fullPath = $prefix . '/' . ltrim($path, '/');
        $normalized = $fullPath === '/' ? '/' : rtrim($fullPath, '/');
        if ($normalized === '') {
            $normalized = '/';
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $regex = '#^' . $regex . '$#';

        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $normalized,
            'regex' => $regex,
            'handler' => $handler,
            'middleware' => array_merge($groupMiddleware, $middleware),
        ];
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $path = $request->path();
        $pathMatchedDifferentMethod = false;

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                if ($route['method'] !== $method) {
                    $pathMatchedDifferentMethod = true;
                    continue;
                }
                $params = [];
                foreach ($matches as $k => $v) {
                    if (is_string($k)) {
                        $params[$k] = urldecode($v);
                    }
                }
                $request->setParams($params);

                $coreHandler = function (Request $req) use ($route): Response {
                    $handler = $route['handler'];
                    if (is_array($handler)) {
                        [$class, $action] = $handler;
                        $instance = new $class();
                        return $instance->$action($req);
                    }
                    return $handler($req);
                };

                $pipeline = array_reduce(
                    array_reverse($route['middleware']),
                    static function (callable $next, mixed $mw): callable {
                        return static function (Request $req) use ($next, $mw): Response {
                            if (is_string($mw)) {
                                $instance = new $mw();
                                return $instance->handle($req, $next);
                            }
                            if (is_array($mw)) {
                                [$class, $arg] = $mw;
                                $instance = new $class($arg);
                                return $instance->handle($req, $next);
                            }
                            return $mw->handle($req, $next);
                        };
                    },
                    $coreHandler
                );

                return $pipeline($request);
            }
        }

        if ($pathMatchedDifferentMethod) {
            return Response::abort($request, 405, 'Phương thức HTTP không được hỗ trợ');
        }
        return Response::abort($request, 404, 'Không tìm thấy trang hoặc tài nguyên yêu cầu');
    }
}
