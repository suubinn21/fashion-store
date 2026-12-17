<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Env;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('vnd')) {
    function vnd(int|float|string|null $amount): string
    {
        $num = (float) ($amount ?? 0);
        return number_format($num, 0, ',', '.') . '₫';
    }
}

if (!function_exists('dt_vn')) {
    function dt_vn(?string $utcDatetime, string $format = 'd/m/Y H:i'): string
    {
        if (!$utcDatetime) {
            return '—';
        }
        try {
            $dt = new DateTimeImmutable($utcDatetime, new DateTimeZone('UTC'));
            $tz = new DateTimeZone((string) Env::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'));
            return $dt->setTimezone($tz)->format($format);
        } catch (Throwable) {
            return e($utcDatetime);
        }
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('auth_can')) {
    function auth_can(string $permission): bool
    {
        return Auth::can($permission);
    }
}

if (!function_exists('order_status_label')) {
    function order_status_label(string $status): array
    {
        return match ($status) {
            'pending_payment' => ['Chờ thanh toán', 'amber'],
            'pending_confirmation' => ['Chờ xác nhận', 'amber'],
            'confirmed' => ['Đã xác nhận', 'blue'],
            'processing' => ['Đang chuẩn bị hàng', 'blue'],
            'packed' => ['Đã đóng gói', 'indigo'],
            'shipping' => ['Đang giao hàng', 'indigo'],
            'delivered' => ['Đã giao hàng', 'green'],
            'completed' => ['Hoàn tất', 'green'],
            'cancelled' => ['Đã hủy', 'red'],
            'returned' => ['Đã hoàn trả', 'slate'],
            default => [$status, 'slate'],
        };
    }
}

if (!function_exists('payment_status_label')) {
    function payment_status_label(string $status): array
    {
        return match ($status) {
            'unpaid', 'pending' => ['Chưa thanh toán', 'amber'],
            'paid' => ['Đã thanh toán', 'green'],
            'failed' => ['Thất bại', 'red'],
            'refunded' => ['Đã hoàn tiền', 'slate'],
            'partial_refund' => ['Hoàn một phần', 'indigo'],
            'reconciliation_required' => ['Cần đối soát', 'red'],
            default => [$status, 'slate'],
        };
    }
}

if (!function_exists('slugify_vn')) {
    function slugify_vn(string $text): string
    {
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
            'À'=>'a','Á'=>'a','Ạ'=>'a','Ả'=>'a','Ã'=>'a','Â'=>'a','Ầ'=>'a','Ấ'=>'a','Ậ'=>'a','Ẩ'=>'a','Ẫ'=>'a','Ă'=>'a','Ằ'=>'a','Ắ'=>'a','Ặ'=>'a','Ẳ'=>'a','Ẵ'=>'a',
            'È'=>'e','É'=>'e','Ẹ'=>'e','Ẻ'=>'e','Ẽ'=>'e','Ê'=>'e','Ề'=>'e','Ế'=>'e','Ệ'=>'e','Ể'=>'e','Ễ'=>'e',
            'Ì'=>'i','Í'=>'i','Ị'=>'i','Ỉ'=>'i','Ĩ'=>'i',
            'Ò'=>'o','Ó'=>'o','Ọ'=>'o','Ỏ'=>'o','Õ'=>'o','Ô'=>'o','Ồ'=>'o','Ố'=>'o','Ộ'=>'o','Ổ'=>'o','Ỗ'=>'o','Ơ'=>'o','Ờ'=>'o','Ớ'=>'o','Ợ'=>'o','Ở'=>'o','Ỡ'=>'o',
            'Ù'=>'u','Ú'=>'u','Ụ'=>'u','Ủ'=>'u','Ũ'=>'u','Ư'=>'u','Ừ'=>'u','Ứ'=>'u','Ự'=>'u','Ử'=>'u','Ữ'=>'u',
            'Ỳ'=>'y','Ý'=>'y','Ỵ'=>'y','Ỷ'=>'y','Ỹ'=>'y','Đ'=>'d',
        ];
        $str = strtr(trim($text), $map);
        $str = strtolower($str);
        $str = preg_replace('/[^a-z0-9]+/', '-', $str) ?? '';
        return trim($str, '-') ?: 'item-' . bin2hex(random_bytes(3));
    }
}
