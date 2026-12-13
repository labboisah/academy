<?php

namespace App\Domain\Finance\Providers;

use App\Domain\Finance\Contracts\PaymentProvider;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaystackProvider implements PaymentProvider
{
    public function initializeCheckout(
        string $reference,
        string $amount,
        string $currency,
        string $email,
        string $callbackUrl,
        ?array $customerDetails = null,
        ?array $paymentMethod = null,
        ?string $idempotencyKey = null,
    ): array {
        $amountInMinorUnits = BigDecimal::of($amount)
            ->multipliedBy(100)
            ->toScale(0, RoundingMode::Unnecessary)
            ->__toString();
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken((string) config('services.paystack.secret'))
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $email,
                'amount' => (int) $amountInMinorUnits,
                'currency' => $currency,
                'reference' => $reference,
                'callback_url' => $callbackUrl,
            ])
            ->throw();
        $responseData = $response->json();
        $data = is_array($responseData) ? ($responseData['data'] ?? null) : null;

        if (! is_array($data)
            || ($responseData['status'] ?? false) !== true
            || ! is_string($data['authorization_url'] ?? null)
            || ($data['reference'] ?? null) !== $reference) {
            throw new RuntimeException('Paystack returned an invalid checkout response.');
        }

        return [
            'checkout_url' => $data['authorization_url'],
            'reference' => $reference,
            'status' => 'pending',
            'transaction_id' => $reference,
            'next_action' => [
                'type' => 'redirect_url',
                'redirect_url' => ['url' => $data['authorization_url']],
            ],
        ];
    }

    public function verify(string $reference): array
    {
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken((string) config('services.paystack.secret'))
            ->get('https://api.paystack.co/transaction/verify/'.rawurlencode($reference))
            ->throw();

        $data = $response->json('data');
        if (! is_array($data)) {
            return ['status' => 'failed', 'amount' => null, 'currency' => null, 'reference' => null];
        }
        if (($data['status'] ?? null) !== 'success') {
            return [
                'status' => 'failed',
                'amount' => null,
                'currency' => null,
                'reference' => $data['reference'] ?? null,
            ];
        }

        return [
            'status' => 'successful',
            'amount' => BigDecimal::of((string) ($data['amount'] ?? 0))
                ->dividedBy(100, 2, RoundingMode::Unnecessary)
                ->__toString(),
            'currency' => $data['currency'] ?? null,
            'reference' => $data['reference'] ?? null,
        ];
    }

    public function verifyWebhookSignature(string $rawBody, array $headers): bool
    {
        $signature = $headers['x-paystack-signature'][0] ?? $headers['X-Paystack-Signature'][0] ?? null;
        $secret = (string) config('services.paystack.secret');

        return $secret !== ''
            && is_string($signature)
            && hash_equals(hash_hmac('sha512', $rawBody, $secret), $signature);
    }
}
