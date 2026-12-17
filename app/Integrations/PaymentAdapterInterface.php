<?php

declare(strict_types=1);

namespace App\Integrations;

interface PaymentAdapterInterface
{
    public function code(): string;

    /**
     * @return array{redirect_url?: string, qr_payload?: array, instructions?: array, provider_reference?: string}
     */
    public function createPayment(array $order, array $payment): array;

    /**
     * @return array{
     *     valid: bool,
     *     status: string,
     *     event_id: string,
     *     transaction_reference: string,
     *     provider_transaction_id: string,
     *     amount: float,
     *     response_code: string,
     *     reason?: string,
     *     account_number?: string
     * }
     */
    public function verifyWebhook(array $payload, array $headers, string $rawBody): array;

    public function refund(array $payment, array $refund): array;
}
