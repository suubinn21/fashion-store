<?php

declare(strict_types=1);

namespace App\Core;

class Response
{
    private int $status;
    private array $headers;
    private string $content;

    public function __construct(string $content = '', int $status = 200, array $headers = [])
    {
        $this->content = $content;
        $this->status = $status;
        $this->headers = $headers;
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
            $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function redirect(string $url, int $status = 302): self
    {
        return new self('', $status, ['Location' => $url]);
    }

    public static function view(string $template, array $data = [], ?string $layout = 'layouts/customer', int $status = 200): self
    {
        return self::html(View::render($template, $data, $layout), $status);
    }

    public static function abort(Request $request, int $status, string $message = 'Lỗi yêu cầu'): self
    {
        if ($request->expectsJson()) {
            return self::json(['success' => false, 'error' => $message], $status);
        }
        return self::view('errors/error', [
            'status' => $status,
            'message' => $message,
            'pageTitle' => "Lỗi {$status}",
        ], 'layouts/customer', $status);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header("{$name}: {$value}");
            }
        }
        echo $this->content;
    }
}
