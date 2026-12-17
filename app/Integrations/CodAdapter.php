<?php

declare(strict_types=1);

namespace App\Integrations;

class CodAdapter implements PaymentAdapterInterface
{
    public function code(): string
    {
        return 'cod';
    }

    public function createPayment(array $order, array $payment): array
    {
        return [
            'instructions' => [
                'message' => 'Đơn hàng thanh toán khi nhận hàng (COD). Thanh toán sẽ được xác nhận sau khi đối tác vận chuyển thu hộ thành công.',
                'amount' => (float) $payment['amount'],
                'reference' => $payment['transaction_reference'],
            ],
        ];
    }

    public function verifyWebhook(array $payload, array $headers, string $rawBody): array
    {
        return [
            'valid' => false,
            'status' => 'failed',
            'event_id' => '',
            'transaction_reference' => '',
            'provider_transaction_id' => '',
            'amount' => 0.0,
            'response_code' => 'NOT_SUPPORTED',
            'reason' => 'COD không sử dụng webhook thanh toán trực tiếp; xác nhận qua vận chuyển.',
        ];
    }

    public function refund(array $payment, array $refund): array
    {
        return [
            'success' => true,
            'provider_refund_id' => 'COD-REF-' . $refund['refund_code'],
            'message' => 'Ghi nhận hoàn tiền chuyển khoản/nội bộ cho đơn COD.',
        ];
    }
}
