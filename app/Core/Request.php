<?php

declare(strict_types=1);

namespace App\Core;

class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $body;
    private array $headers;
    private array $files;
    private string $rawBody;
    private array $params = [];

    public function __construct(
        ?string $method = null,
        ?string $uri = null,
        ?array $query = null,
        ?array $body = null,
        ?array $headers = null,
        ?string $rawBody = null,
        ?array $files = null
    ) {
        $this->rawBody = $rawBody ?? (string) @file_get_contents('php://input');
        $rawMethod = strtoupper($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $postData = $body ?? $_POST;

        if ($rawMethod === 'POST' && isset($postData['_method'])) {
            $override = strtoupper((string) $postData['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $rawMethod = $override;
            }
        }
        $this->method = $rawMethod;

        $requestUri = $uri ?? ($_SERVER['REQUEST_URI'] ?? '/');
        $parsedPath = parse_url($requestUri, PHP_URL_PATH) ?: '/';
        $this->path = $parsedPath === '/' ? '/' : rtrim($parsedPath, '/');

        $this->query = $query ?? $_GET;
        $this->headers = $headers ?? $this->extractHeaders();
        $this->files = $files ?? $_FILES;

        if ($body !== null) {
            $this->body = $body;
        } else {
            $contentType = strtolower($this->header('Content-Type') ?? '');
            if (str_contains($contentType, 'application/json') && $this->rawBody !== '') {
                $decoded = json_decode($this->rawBody, true);
                $this->body = is_array($decoded) ? $decoded : [];
            } else {
                $this->body = $postData;
            }
        }
    }

    private function extractHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($k, 5)))));
                $headers[strtolower($name)] = (string) $v;
            } elseif (in_array($k, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = str_replace('_', '-', strtolower($k));
                $headers[$name] = (string) $v;
            }
        }
        return $headers;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return array_merge($this->query, $this->body);
        }
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return $this->body;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }

    public function expectsJson(): bool
    {
        $accept = strtolower($this->header('Accept') ?? '');
        return $this->isApi() || str_contains($accept, 'application/json');
    }
}
