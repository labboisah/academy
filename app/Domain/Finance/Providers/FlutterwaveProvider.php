<?php

namespace App\Domain\Finance\Providers;

use App\Domain\Finance\Contracts\PaymentProvider;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FlutterwaveProvider implements PaymentProvider
{
    public function initializeCheckout(
        string $reference,
        string $amount,
        string $currency,
        string $email,
        string $callbackUrl,
    ): array {
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken((string) config('services.flutterwave.secret'))
            ->post('https://api.flutterwave.com/v3/payments', [
                'tx_ref' => $reference,
                'amount' => $amount,
                'currency' => $currency,
                'redirect_url' => $callbackUrl,
                'customer' => ['email' => $email],
            ])
            ->throw();
        $responseData = $response->json();
        $data = is_array($responseData) ? ($responseData['data'] ?? null) : null;

        if (! is_array($data)
            || ($responseData['status'] ?? null) !== 'success'
            || ($data['link'] ?? null) === null
            || ! is_string($data['link'])
            || ($data['tx_ref'] ?? null) !== $reference) {
            throw new RuntimeException('Flutterwave returned an invalid checkout response.');
        }

        return [
            'checkout_url' => $data['link'],
            'reference' => $reference,
        ];
    }

    public function verify(string $reference): array
    {
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken((string) config('services.flutterwave.secret'))
            ->get('https://api.flutterwave.com/v3/transactions/'.rawurlencode($reference).'/verify')
            ->throw();

        $data = $response->json('data');
        if (! is_array($data)) {
            return ['status' => 'failed', 'amount' => null, 'currency' => null, 'reference' => null];
        }
        if (($data['status'] ?? null) !== 'successful') {
            return [
                'status' => 'failed',
                'amount' => null,
                'currency' => null,
                'reference' => $data['tx_ref'] ?? null,
            ];
        }

        return [
            'status' => 'successful',
            'amount' => BigDecimal::of((string) ($data['amount'] ?? 0))
                ->toScale(2, RoundingMode::Unnecessary)
                ->__toString(),
            'currency' => $data['currency'] ?? null,
            'reference' => $data['tx_ref'] ?? null,
        ];
    }

    public function verifyWebhookSignature(string $rawBody, array $headers): bool
    {
        $signature = $headers['verif-hash'][0] ?? $headers['Verif-Hash'][0] ?? null;
        $secret = (string) config('services.flutterwave.webhook_secret');

        return $secret !== ''
            && is_string($signature)
            && hash_equals($secret, $signature);
    }
}
