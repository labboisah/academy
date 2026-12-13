<?php

namespace App\Domain\Finance\Contracts;

interface PaymentProvider
{
    /**
     * @return array{
     *     checkout_url?: string|null,
     *     reference: string,
     *     status?: string,
     *     transaction_id?: string,
     *     next_action?: array<string, mixed>
     * }
     */
    public function initializeCheckout(
        string $reference,
        string $amount,
        string $currency,
        string $email,
        string $callbackUrl,
        ?array $customerDetails = null,
        ?array $paymentMethod = null,
        ?string $idempotencyKey = null,
    ): array;

    public function verify(string $reference): array;

    public function verifyWebhookSignature(string $rawBody, array $headers): bool;
}
