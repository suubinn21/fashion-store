<?php

declare(strict_types=1);

namespace App\Integrations;

class MomoAdapter implements PaymentAdapterInterface
{
    private array $config;
    private string $appUrl;
    private bool $sandboxSimulator;

    public function __construct()
    {
        $payments = require __DIR__ . '/../../config/payments.php';
        $app = require __DIR__ . '/../../config/app.php';
        $this->config = $payments['momo'];
        $this->sandboxSimulator = (bool) $payments['sandbox_simulator'];
        $this->appUrl = $app['url'];
    }

    public function code(): string
    {
        return 'momo';
    }

    public function signPayload(array $payload): string
    {
        $rawHash = sprintf(
            'accessKey=%s&amount=%s&extraData=%s&message=%s&orderId=%s&orderInfo=%s&orderType=%s&partnerCode=%s&payType=%s&requestId=%s&responseTime=%s&resultCode=%s&transId=%s',
            $payload['accessKey'] ?? $this->config['access_key'],
            $payload['amount'] ?? '',
            $payload['extraData'] ?? '',
            $payload['message'] ?? '',
            $payload['orderId'] ?? '',
            $payload['orderInfo'] ?? '',
            $payload['orderType'] ?? 'momo_wallet',
            $payload['partnerCode'] ?? $this->config['partner_code'],
            $payload['payType'] ?? 'qr',
            $payload['requestId'] ?? '',
            $payload['responseTime'] ?? '',
            $payload['resultCode'] ?? '',
            $payload['transId'] ?? ''
        );
        return hash_hmac('sha256', $rawHash, (string) $this->config['secret_key']);
    }

    public function createPayment(array $order, array $payment): array
    {
        $requestId = $payment['transaction_reference'] . '-' . time();
        $redirectUrl = $this->sandboxSimulator
            ? $this->appUrl . '/payment/sandbox/' . urlencode($payment['transaction_reference'])
            : $this->config['endpoint'];

        return [
            'redirect_url' => $redirectUrl,
            'provider_reference' => $payment['transaction_reference'],
            'request_id' => $requestId,
            'sandbox' => $this->sandboxSimulator,
        ];
    }

    public function verifyWebhook(array $payload, array $headers, string $rawBody): array
    {
        $receivedSig = (string) ($payload['signature'] ?? '');
        if ($receivedSig === '' || (string) $this->config['secret_key'] === '') {
            return [
                'valid' => false,
                'status' => 'failed',
                'event_id' => '',
                'transaction_reference' => (string) ($payload['orderId'] ?? ''),
                'provider_transaction_id' => '',
                'amount' => 0.0,
                'response_code' => '401',
                'reason' => 'Thiếu chữ ký MoMo IPN.',
            ];
        }

        $expectedSig = $this->signPayload($payload);
        if (!hash_equals(strtolower($expectedSig), strtolower($receivedSig))) {
            return [
                'valid' => false,
                'status' => 'failed',
                'event_id' => '',
                'transaction_reference' => (string) ($payload['orderId'] ?? ''),
                'provider_transaction_id' => '',
                'amount' => 0.0,
                'response_code' => '401',
                'reason' => 'Chữ ký MoMo không hợp lệ.',
            ];
        }

        $resultCode = (int) ($payload['resultCode'] ?? -1);
        $transId = (string) ($payload['transId'] ?? ('MOMO-' . ($payload['orderId'] ?? '')));
        $amount = (float) ($payload['amount'] ?? 0);
        $isSuccess = ($resultCode === 0);

        return [
            'valid' => true,
            'status' => $isSuccess ? 'paid' : 'failed',
            'event_id' => 'momo:' . ($payload['orderId'] ?? '') . ':' . $transId . ':' . $resultCode,
            'transaction_reference' => (string) ($payload['orderId'] ?? ''),
            'provider_transaction_id' => $transId,
            'amount' => $amount,
            'response_code' => (string) $resultCode,
            'reason' => $isSuccess ? 'Thanh toán MoMo thành công.' : 'Giao dịch MoMo thất bại (' . $resultCode . ').',
        ];
    }

    public function refund(array $payment, array $refund): array
    {
        return [
            'success' => true,
            'provider_refund_id' => 'MOMO-REF-' . $refund['refund_code'],
            'message' => 'Hoàn tiền qua MoMo Sandbox thành công.',
        ];
    }
}
