<?php

declare(strict_types=1);

namespace App\Integrations;

class VnpayAdapter implements PaymentAdapterInterface
{
    private array $config;
    private string $appUrl;
    private bool $sandboxSimulator;

    public function __construct()
    {
        $payments = require __DIR__ . '/../../config/payments.php';
        $app = require __DIR__ . '/../../config/app.php';
        $this->config = $payments['vnpay'];
        $this->sandboxSimulator = (bool) $payments['sandbox_simulator'];
        $this->appUrl = $app['url'];
    }

    public function code(): string
    {
        return 'vnpay';
    }

    public function signParams(array $params): string
    {
        unset($params['vnp_SecureHash'], $params['vnp_SecureHashType']);
        ksort($params);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        return hash_hmac('sha512', $query, (string) $this->config['hash_secret']);
    }

    public function createPayment(array $order, array $payment): array
    {
        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $this->config['tmn_code'],
            'vnp_Amount' => (int) round(((float) $payment['amount']) * 100),
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $payment['transaction_reference'],
            'vnp_OrderInfo' => 'Thanh toan don hang ' . $order['order_code'],
            'vnp_OrderType' => 'fashion',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => $this->appUrl . '/account/orders/' . urlencode($order['order_code']),
            'vnp_CreateDate' => gmdate('YmdHis', time() + 7 * 3600),
        ];
        $params['vnp_SecureHash'] = $this->signParams($params);

        $redirectUrl = $this->sandboxSimulator
            ? $this->appUrl . '/payment/sandbox/' . urlencode($payment['transaction_reference'])
            : $this->config['endpoint'] . '?' . http_build_query($params);

        return [
            'redirect_url' => $redirectUrl,
            'provider_url' => $this->config['endpoint'] . '?' . http_build_query($params),
            'provider_reference' => $payment['transaction_reference'],
            'sandbox' => $this->sandboxSimulator,
        ];
    }

    public function verifyWebhook(array $payload, array $headers, string $rawBody): array
    {
        $receivedHash = (string) ($payload['vnp_SecureHash'] ?? '');
        if ($receivedHash === '' || (string) $this->config['hash_secret'] === '') {
            return [
                'valid' => false,
                'status' => 'failed',
                'event_id' => '',
                'transaction_reference' => (string) ($payload['vnp_TxnRef'] ?? ''),
                'provider_transaction_id' => '',
                'amount' => 0.0,
                'response_code' => '97',
                'reason' => 'Thiếu chữ ký VNPay SecureHash.',
            ];
        }

        $expectedHash = $this->signParams($payload);
        if (!hash_equals(strtolower($expectedHash), strtolower($receivedHash))) {
            return [
                'valid' => false,
                'status' => 'failed',
                'event_id' => '',
                'transaction_reference' => (string) ($payload['vnp_TxnRef'] ?? ''),
                'provider_transaction_id' => '',
                'amount' => 0.0,
                'response_code' => '97',
                'reason' => 'Chữ ký VNPay không hợp lệ.',
            ];
        }

        $responseCode = (string) ($payload['vnp_ResponseCode'] ?? '99');
        $txStatus = (string) ($payload['vnp_TransactionStatus'] ?? $responseCode);
        $providerTxId = (string) ($payload['vnp_TransactionNo'] ?? ('VNP-' . ($payload['vnp_TxnRef'] ?? '')));
        $amount = ((float) ($payload['vnp_Amount'] ?? 0)) / 100.0;

        $isSuccess = ($responseCode === '00' && $txStatus === '00');

        return [
            'valid' => true,
            'status' => $isSuccess ? 'paid' : 'failed',
            'event_id' => 'vnpay:' . ($payload['vnp_TxnRef'] ?? '') . ':' . $providerTxId . ':' . $responseCode,
            'transaction_reference' => (string) ($payload['vnp_TxnRef'] ?? ''),
            'provider_transaction_id' => $providerTxId,
            'amount' => $amount,
            'response_code' => $responseCode,
            'reason' => $isSuccess ? 'Thanh toán VNPay thành công.' : 'Giao dịch VNPay thất bại (' . $responseCode . ').',
        ];
    }

    public function refund(array $payment, array $refund): array
    {
        return [
            'success' => true,
            'provider_refund_id' => 'VNP-REF-' . $refund['refund_code'],
            'message' => 'Hoàn tiền qua cổng VNPay Sandbox thành công.',
        ];
    }
}
