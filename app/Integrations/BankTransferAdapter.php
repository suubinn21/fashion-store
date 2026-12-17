<?php

declare(strict_types=1);

namespace App\Integrations;

class BankTransferAdapter implements PaymentAdapterInterface
{
    private array $config;
    private string $appUrl;

    public function __construct()
    {
        $payments = require __DIR__ . '/../../config/payments.php';
        $app = require __DIR__ . '/../../config/app.php';
        $this->config = $payments['bank'];
        $this->appUrl = $app['url'];
    }

    public function code(): string
    {
        return 'bank_transfer';
    }

    public function signRawBody(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, (string) $this->config['webhook_secret']);
    }

    public function createPayment(array $order, array $payment): array
    {
        $transferContent = 'FS ' . $order['order_code'];
        return [
            'redirect_url' => $this->appUrl . '/payment/sandbox/' . urlencode($payment['transaction_reference']),
            'qr_payload' => [
                'bank_code' => $this->config['bank_code'],
                'account_number' => $this->config['account_number'],
                'account_name' => $this->config['account_name'],
                'amount' => (float) $payment['amount'],
                'transfer_content' => $transferContent,
                'reference' => $payment['transaction_reference'],
            ],
        ];
    }

    public function verifyWebhook(array $payload, array $headers, string $rawBody): array
    {
        $sig = (string) ($headers['x-webhook-signature'] ?? ($payload['signature'] ?? ''));
        $secret = (string) $this->config['webhook_secret'];

        if ($sig === '' || $secret === '') {
            return [
                'valid' => false,
                'status' => 'failed',
                'event_id' => '',
                'transaction_reference' => '',
                'provider_transaction_id' => '',
                'amount' => 0.0,
                'response_code' => '401',
                'reason' => 'Thiếu chữ ký webhook ngân hàng.',
            ];
        }

        $bodyToSign = $rawBody !== '' ? $rawBody : (json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
        $expected = $this->signRawBody($bodyToSign);
        if (!hash_equals(strtolower($expected), strtolower($sig))) {
            return [
                'valid' => false,
                'status' => 'failed',
                'event_id' => '',
                'transaction_reference' => '',
                'provider_transaction_id' => '',
                'amount' => 0.0,
                'response_code' => '401',
                'reason' => 'Chữ ký webhook ngân hàng không hợp lệ.',
            ];
        }

        $accountNumber = (string) ($payload['account_number'] ?? '');
        if ($this->config['account_number'] !== '' && $accountNumber !== $this->config['account_number']) {
            return [
                'valid' => false,
                'status' => 'failed',
                'event_id' => '',
                'transaction_reference' => '',
                'provider_transaction_id' => '',
                'amount' => 0.0,
                'response_code' => '403',
                'reason' => 'Tài khoản nhận không khớp cấu hình cửa hàng.',
            ];
        }

        $providerTxId = (string) ($payload['bank_transaction_id'] ?? ('BNK-' . uniqid()));
        $eventId = (string) ($payload['event_id'] ?? ('bank:' . $providerTxId));

        return [
            'valid' => true,
            'status' => 'paid',
            'event_id' => $eventId,
            'transaction_reference' => (string) ($payload['transaction_reference'] ?? ''),
            'order_code' => (string) ($payload['order_code'] ?? ''),
            'transfer_content' => (string) ($payload['transfer_content'] ?? ''),
            'provider_transaction_id' => $providerTxId,
            'amount' => (float) ($payload['amount'] ?? 0),
            'response_code' => '00',
            'account_number' => $accountNumber,
        ];
    }

    public function refund(array $payment, array $refund): array
    {
        return [
            'success' => true,
            'provider_refund_id' => 'BNK-REF-' . $refund['refund_code'],
            'message' => 'Đã ghi nhận hoàn tiền chuyển khoản ngân hàng.',
        ];
    }
}
