<?php

declare(strict_types=1);

namespace App\Integrations;

interface ShippingAdapterInterface
{
    public function createWaybill(array $order, array $provider): array;

    public function verifyWebhook(array $payload, array $headers, string $rawBody): array;
}
