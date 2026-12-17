<?php

declare(strict_types=1);

namespace App\Integrations;

class StandardShippingAdapter implements ShippingAdapterInterface
{
    private array $config;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../../config/shipping.php';
    }

    public function signRawBody(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, (string) $this->config['webhook_secret']);
    }

    public function createWaybill(array $order, array $provider): array
    {
        $prefix = strtoupper(substr((string) $provider['code'], 0, 4));
        $trackingCode = $prefix . '-' . str_replace('FS-', '', (string) $order['order_code']) . '-' . strtoupper(bin2hex(random_bytes(2)));

        return [
            'tracking_code' => $trackingCode,
            'status' => 'ready_to_pick',
            'description' => 'Đã tạo vận đơn trên hệ thống đối tác ' . $provider['name'],
        ];
    }

    public function verifyWebhook(array $payload, array $headers, string $rawBody): array
    {
        $sig = (string) ($headers['x-webhook-signature'] ?? ($payload['signature'] ?? ''));
        $secret = (string) $this->config['webhook_secret'];
        if ($sig === '' || $secret === '') {
            return ['valid' => false, 'reason' => 'Thiếu chữ ký webhook vận chuyển.'];
        }

        $bodyToSign = $rawBody !== '' ? $rawBody : (json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
        $expected = $this->signRawBody($bodyToSign);
        if (!hash_equals(strtolower($expected), strtolower($sig))) {
            return ['valid' => false, 'reason' => 'Chữ ký webhook vận chuyển không hợp lệ.'];
        }

        $trackingCode = (string) ($payload['tracking_code'] ?? '');
        $status = (string) ($payload['status'] ?? '');
        $eventId = (string) ($payload['event_id'] ?? ('ship:' . $trackingCode . ':' . $status . ':' . ($payload['event_time'] ?? gmdate('YmdHis'))));

        return [
            'valid' => true,
            'event_id' => $eventId,
            'tracking_code' => $trackingCode,
            'status' => $status,
            'description' => (string) ($payload['description'] ?? ('Cập nhật vận đơn: ' . $status)),
            'cod_collected' => !empty($payload['cod_collected']),
            'event_time' => $payload['event_time'] ?? null,
        ];
    }
}
