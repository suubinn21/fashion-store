<?php

declare(strict_types=1);

namespace App\Core;

class Validator
{
    public static function requireFields(array $data, array $fields): array
    {
        $errors = [];
        foreach ($fields as $field => $label) {
            $val = $data[$field] ?? null;
            if ($val === null || (is_string($val) && trim($val) === '')) {
                $errors[$field] = "{$label} không được để trống.";
            }
        }
        return $errors;
    }

    public static function isValidEmail(?string $email): bool
    {
        return is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isValidPhone(?string $phone): bool
    {
        if (!is_string($phone)) {
            return false;
        }
        $clean = preg_replace('/[\s\.\-]/', '', $phone);
        return preg_match('/^(0|\+84)[0-9]{8,10}$/', $clean) === 1;
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if (!is_string($phone) || trim($phone) === '') {
            return null;
        }
        $clean = preg_replace('/[\s\.\-]/', '', trim($phone));
        if (str_starts_with($clean, '+84')) {
            $clean = '0' . substr($clean, 3);
        }
        return $clean;
    }
}
