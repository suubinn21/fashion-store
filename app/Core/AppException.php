<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class AppException extends RuntimeException
{
    private int $statusCode;
    private array $errors;

    public function __construct(string $message, int $statusCode = 400, array $errors = [])
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->errors = $errors;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
