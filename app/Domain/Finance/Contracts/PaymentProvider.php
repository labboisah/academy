<?php

namespace App\Domain\Finance\Contracts;

interface PaymentProvider
{
    /**
     * @return array{checkout_url: string, reference: string}
     */
    public function initializeCheckout(
        string $reference,
        string $amount,
        string $currency,
        string $email,
        string $callbackUrl,
    ): array;

    public function verify(string $reference): array;

    public function verifyWebhookSignature(string $rawBody, array $headers): bool;
}
