<?php

namespace App\Domain\Finance\Providers;

use App\Domain\Finance\Contracts\PaymentProvider;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class FlutterwaveProvider implements PaymentProvider
{
    /**
     * @param  array<string, mixed>|null  $customerDetails
     * @param  array<string, mixed>|null  $paymentMethod
     * @return array<string, mixed>
     *
     * @throws RequestException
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
    ): array {
        if (in_array((string) config('services.flutterwave.checkout_mode', 'v3'), ['hosted', 'v3'], true)) {
            return $this->initializeHostedCheckout(
                $reference,
                $amount,
                $currency,
                $email,
                $callbackUrl,
                $customerDetails,
            );
        }

        if ($customerDetails === null || $paymentMethod === null || ! is_string($paymentMethod['type'] ?? null)) {
            throw new RuntimeException('Flutterwave V4 checkout requires customer and payment method details.');
        }

        $idempotencyKey ??= (string) Str::uuid();
        $type = $paymentMethod['type'];

        $response = Http::connectTimeout(3)
            ->timeout(15)
            ->withToken($this->accessToken())
            ->withHeaders([
                'X-Trace-Id' => (string) Str::uuid(),
                'X-Idempotency-Key' => $idempotencyKey,
            ])
            ->post($this->apiUrl('/orchestration/direct-charges'), [
                'amount' => $this->apiAmount($amount),
                'currency' => $currency,
                'reference' => $reference,
                'payment_method' => $paymentMethod,
                'redirect_url' => $callbackUrl,
                'customer' => $this->customerPayload($customerDetails, $email),
            ]);

        if (! $response->successful()) {
            $this->throwV4ResponseException('direct charge', $response);
        }

        $responseData = $response->json();
        $data = is_array($responseData) ? ($responseData['data'] ?? null) : null;

        if (! is_array($data)
            || ($responseData['status'] ?? null) !== 'success'
            || ! is_string($data['id'] ?? null)
            || ($data['reference'] ?? null) !== $reference) {
            throw new RuntimeException('Flutterwave returned an invalid V4 charge response.');
        }

        $nextAction = $this->normalizeNextAction(
            is_array($data['next_action'] ?? null) ? $data['next_action'] : [],
        );
        $checkoutUrl = data_get($nextAction, 'redirect_url.url');

        return [
            'checkout_url' => is_string($checkoutUrl) ? $checkoutUrl : null,
            'reference' => $reference,
            'verification_reference' => $reference,
            'status' => $this->normalizeStatus($data['status'] ?? 'pending'),
            'transaction_id' => $data['id'],
            'next_action' => $nextAction,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $customerDetails
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    private function initializeHostedCheckout(
        string $reference,
        string $amount,
        string $currency,
        string $email,
        string $callbackUrl,
        ?array $customerDetails,
    ): array {
        $secret = (string) config('services.flutterwave.secret');
        if ($secret === '') {
            throw new RuntimeException('Flutterwave hosted checkout secret key is not configured.');
        }

        $customer = $this->hostedCustomer($customerDetails);
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken($secret)
            ->post('https://api.flutterwave.com/v3/payments', [
                'tx_ref' => $reference,
                'amount' => $amount,
                'currency' => $currency,
                'redirect_url' => $callbackUrl,
                'customer' => array_filter([
                    'email' => $email,
                    'name' => $customer['name'] !== '' ? $customer['name'] : null,
                    'phone_number' => $customer['phone_number'] !== '' ? $customer['phone_number'] : null,
                ]),
                'customizations' => [
                    'title' => 'KernelBridge Academy',
                    'description' => 'Application fee',
                ],
            ])
            ->throw();

        $responseData = $response->json();
        $data = is_array($responseData) ? ($responseData['data'] ?? null) : null;
        if (! is_array($data)
            || ($responseData['status'] ?? null) !== 'success'
            || ! is_string($data['link'] ?? null)) {
            $message = is_string($responseData['message'] ?? null)
                ? $responseData['message']
                : 'Flutterwave returned an invalid hosted checkout response.';
            report(new RuntimeException('Flutterwave V3 payments error: '.$message, 0));

            throw new RuntimeException($message);
        }

        return [
            'checkout_url' => $data['link'],
            'reference' => $reference,
            'verification_reference' => $reference,
            'status' => 'pending',
            'transaction_id' => $reference,
            'next_action' => [
                'type' => 'redirect_url',
                'redirect_url' => ['url' => $data['link']],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $customerDetails
     * @return array{name: string, phone_number: string}
     */
    private function hostedCustomer(?array $customerDetails): array
    {
        if (! is_array($customerDetails)) {
            return ['name' => '', 'phone_number' => ''];
        }

        $name = collect($customerDetails['name'] ?? [])
            ->only(['first', 'middle', 'last'])
            ->filter(fn (mixed $value): bool => is_string($value) && trim($value) !== '')
            ->implode(' ');
        $phone = $customerDetails['phone'] ?? [];

        return [
            'name' => trim($name),
            'phone_number' => is_string($phone['number'] ?? null) ? (string) $phone['number'] : '',
        ];
    }

    /**
     * @return array{status: string, amount: ?string, currency: ?string, reference: ?string, transaction_id: ?string}
     *
     * @throws RequestException
     */
    public function verify(string $reference): array
    {
        if (in_array((string) config('services.flutterwave.checkout_mode', 'v3'), ['hosted', 'v3'], true)) {
            return $this->verifyHosted($reference);
        }

        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken($this->accessToken())
            ->withHeaders(['X-Trace-Id' => (string) Str::uuid()])
            ->get($this->apiUrl('/charges/'.rawurlencode($reference)))
            ->throw();

        $responseData = $response->json();
        $data = is_array($responseData) ? ($responseData['data'] ?? null) : null;
        if (! is_array($data)) {
            throw new RuntimeException('Flutterwave returned an invalid V4 charge verification response.');
        }

        $amount = $data['amount'] ?? null;

        return [
            'status' => $this->normalizeStatus($data['status'] ?? 'pending'),
            'amount' => is_string($amount) || is_int($amount) || is_float($amount)
                ? BigDecimal::of((string) $amount)->toScale(2, RoundingMode::Unnecessary)->__toString()
                : null,
            'currency' => is_string($data['currency'] ?? null) ? $data['currency'] : null,
            'reference' => is_string($data['reference'] ?? null) ? $data['reference'] : null,
            'transaction_id' => is_string($data['id'] ?? null) ? $data['id'] : null,
        ];
    }

    /**
     * @return array{status: string, amount: ?string, currency: ?string, reference: ?string, transaction_id: ?string}
     *
     * @throws RequestException
     */
    private function verifyHosted(string $reference): array
    {
        $secret = (string) config('services.flutterwave.secret');
        if ($secret === '') {
            throw new RuntimeException('Flutterwave hosted checkout secret key is not configured.');
        }

        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken($secret)
            ->get('https://api.flutterwave.com/v3/transactions/'.rawurlencode($reference).'/verify')
            ->throw();

        $data = $response->json('data');
        if (! is_array($data)) {
            return [
                'status' => 'failed',
                'amount' => null,
                'currency' => null,
                'reference' => null,
                'transaction_id' => null,
            ];
        }

        $status = $data['status'] ?? null;
        $amount = $data['amount'] ?? null;

        return [
            'status' => $status === 'successful' ? 'successful' : 'failed',
            'amount' => is_string($amount) || is_int($amount) || is_float($amount)
                ? BigDecimal::of((string) $amount)->toScale(2, RoundingMode::Unnecessary)->__toString()
                : null,
            'currency' => is_string($data['currency'] ?? null) ? $data['currency'] : null,
            'reference' => is_string($data['tx_ref'] ?? null) ? $data['tx_ref'] : null,
            'transaction_id' => is_string($data['id'] ?? null) || is_int($data['id'] ?? null)
                ? (string) $data['id']
                : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $authorization
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function authorizeCharge(string $chargeId, array $authorization): array
    {
        $response = Http::connectTimeout(3)
            ->timeout(15)
            ->withToken($this->accessToken())
            ->withHeaders(['X-Trace-Id' => (string) Str::uuid()])
            ->put($this->apiUrl('/charges/'.rawurlencode($chargeId)), [
                'authorization' => $authorization,
            ])
            ->throw();

        $responseData = $response->json();
        $data = is_array($responseData) ? ($responseData['data'] ?? null) : null;
        if (! is_array($data) || ! is_string($data['id'] ?? null)) {
            throw new RuntimeException('Flutterwave returned an invalid V4 authorization response.');
        }

        return [
            'transaction_id' => $data['id'],
            'status' => $this->normalizeStatus($data['status'] ?? 'pending'),
            'next_action' => $this->normalizeNextAction(
                is_array($data['next_action'] ?? null) ? $data['next_action'] : [],
            ),
        ];
    }

    /**
     * @return array<int, array{code: string, name: string}>
     *
     * @throws RequestException
     */
    public function banks(): array
    {
        return Cache::remember('flutterwave.v4.banks.NG', now()->addDay(), function (): array {
            $response = Http::connectTimeout(3)
                ->timeout(10)
                ->withToken($this->accessToken())
                ->withHeaders(['X-Trace-Id' => (string) Str::uuid()])
                ->get($this->apiUrl('/banks'), ['country' => 'NG'])
                ->throw();

            $responseData = $response->json();
            $banks = is_array($responseData) ? ($responseData['data'] ?? null) : null;
            if (($responseData['status'] ?? null) !== 'success' || ! is_array($banks)) {
                throw new RuntimeException('Flutterwave returned an invalid bank list.');
            }

            return collect($banks)
                ->filter(fn (mixed $bank): bool => is_array($bank)
                    && is_string($bank['code'] ?? null)
                    && is_string($bank['name'] ?? null))
                ->map(fn (array $bank): array => [
                    'code' => $bank['code'],
                    'name' => $bank['name'],
                ])
                ->values()
                ->all();
        });
    }

    public static function supportsMethod(string $method, string $currency): bool
    {
        $currency = strtoupper($currency);

        return match ($method) {
            'card' => true,
            'bank_transfer' => in_array($currency, ['NGN', 'GHS'], true),
            'mobile_money' => in_array($currency, ['XOF', 'XAF', 'GHS', 'KES', 'RWF', 'TZS', 'UGX', 'ZMW'], true),
            'opay', 'ussd' => $currency === 'NGN',
            default => false,
        };
    }

    public function verifyWebhookSignature(string $rawBody, array $headers): bool
    {
        if (in_array((string) config('services.flutterwave.checkout_mode', 'v3'), ['hosted', 'v3'], true)) {
            $signatureHeader = $headers['verif-hash']
                ?? $headers['Verif-Hash']
                ?? null;
            $signature = is_array($signatureHeader) ? ($signatureHeader[0] ?? null) : $signatureHeader;
            $secret = (string) config('services.flutterwave.webhook_secret');

            return $secret !== ''
                && is_string($signature)
                && hash_equals($secret, $signature);
        }

        $signatureHeader = $headers['flutterwave-signature']
            ?? $headers['Flutterwave-Signature']
            ?? null;
        $signature = is_array($signatureHeader) ? ($signatureHeader[0] ?? null) : $signatureHeader;
        $secret = (string) config('services.flutterwave.webhook_secret');

        return $secret !== ''
            && is_string($signature)
            && hash_equals(base64_encode(hash_hmac('sha256', $rawBody, $secret, true)), $signature);
    }

    /**
     * @param  array<string, mixed>  $customerDetails
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    private function createVirtualAccount(
        string $reference,
        string $amount,
        string $currency,
        string $email,
        array $customerDetails,
        string $idempotencyKey,
    ): array {
        $customerResponse = Http::connectTimeout(3)
            ->timeout(15)
            ->withToken($this->accessToken())
            ->withHeaders([
                'X-Trace-Id' => (string) Str::uuid(),
                'X-Idempotency-Key' => $idempotencyKey.'-customer',
            ])
            ->post($this->apiUrl('/customers'), $this->customerPayload($customerDetails, $email))
            ->throw();

        $customerResponseData = $customerResponse->json();
        $customer = is_array($customerResponseData) ? ($customerResponseData['data'] ?? null) : null;
        if (! is_array($customer) || ! is_string($customer['id'] ?? null)) {
            throw new RuntimeException('Flutterwave returned an invalid V4 customer response.');
        }

        $accountResponse = Http::connectTimeout(3)
            ->timeout(15)
            ->withToken($this->accessToken())
            ->withHeaders([
                'X-Trace-Id' => (string) Str::uuid(),
                'X-Idempotency-Key' => $idempotencyKey.'-account',
            ])
            ->post($this->apiUrl('/virtual-accounts'), [
                'reference' => $reference,
                'customer_id' => $customer['id'],
                'amount' => $this->apiAmount($amount),
                'currency' => $currency,
                'bank_code' => '090567',
                'account_type' => 'dynamic',
                'expiry' => 3600,
                'narration' => 'KernelBridge Academy application fee',
            ]);

        if (! $accountResponse->successful()) {
            $this->throwV4ResponseException('virtual account', $accountResponse);
        }

        $accountResponseData = $accountResponse->json();
        $account = is_array($accountResponseData) ? ($accountResponseData['data'] ?? null) : null;
        if (! is_array($account)
            || ($accountResponseData['status'] ?? null) !== 'success'
            || ! is_string($account['id'] ?? null)
            || ! is_string($account['account_number'] ?? null)) {
            throw new RuntimeException('Flutterwave returned an invalid V4 virtual account response.');
        }

        $nextAction = [
            'type' => 'payment_instruction',
            'payment_instruction' => [
                'note' => $account['note'] ?? 'Transfer the exact amount to the account below.',
                'account_number' => $account['account_number'],
                'account_bank_name' => $account['account_bank_name'] ?? 'Flutterwave MFB',
                'expires_at' => $account['account_expiration_datetime'] ?? null,
            ],
        ];

        return [
            'checkout_url' => null,
            'reference' => $reference,
            'verification_reference' => is_string($account['reference'] ?? null)
                ? $account['reference']
                : $reference,
            'status' => 'pending',
            'transaction_id' => $account['id'],
            'next_action' => $nextAction,
        ];
    }

    /**
     * @param  array<string, mixed>  $customerDetails
     * @return array<string, mixed>
     */
    private function customerPayload(array $customerDetails, string $email): array
    {
        $name = [
            'first' => $customerDetails['name']['first'],
            'last' => $customerDetails['name']['last'],
        ];
        $payload = [
            'name' => $name,
            'email' => $email,
        ];

        if (is_array($customerDetails['phone'] ?? null)) {
            $payload['phone'] = $customerDetails['phone'];
        }
        if (is_array($customerDetails['address'] ?? null)) {
            $payload['address'] = $customerDetails['address'];
        }

        return $payload;
    }

    private function apiAmount(string $amount): int|float
    {
        $value = BigDecimal::of($amount)->toScale(2, RoundingMode::Unnecessary);

        if ($value->isEqualTo($value->toScale(0, RoundingMode::Down))) {
            return (int) $value->toScale(0, RoundingMode::Unnecessary)->__toString();
        }

        return (float) $value->__toString();
    }

    private function throwV4ResponseException(string $operation, Response $response): never
    {
        $responseData = $response->json();
        $error = is_array($responseData) ? ($responseData['error'] ?? []) : [];
        $message = is_array($error) && is_string($error['message'] ?? null)
            ? $error['message']
            : 'The provider rejected the request.';
        $validationErrors = is_array($error) ? ($error['validation_errors'] ?? []) : [];
        $details = collect($validationErrors)
            ->map(function (mixed $validationError): ?string {
                if (! is_array($validationError)) {
                    return is_string($validationError) ? $validationError : null;
                }

                return is_string($validationError['message'] ?? null)
                    ? $validationError['message']
                    : (is_string($validationError['field_name'] ?? null)
                        ? $validationError['field_name']
                        : null);
            })
            ->filter()
            ->implode('; ');

        report(new RuntimeException(
            'Flutterwave V4 '.$operation.' error (HTTP '.$response->status().'): '.$message
            .($details !== '' ? ' '.$details : ''),
        ));

        throw new RuntimeException(
            'Flutterwave rejected the '.$operation.' request.'
            .($details !== '' ? ' '.$details : ' '.$message),
        );
    }

    private function accessToken(): string
    {
        $clientId = (string) config('services.flutterwave.client_id');
        $clientSecret = (string) config('services.flutterwave.client_secret');
        if ($clientId === '' || $clientSecret === '') {
            throw new RuntimeException('Flutterwave V4 client ID and client secret are not configured.');
        }

        $baseUrl = (string) config('services.flutterwave.api_base_url');
        $cacheKey = 'flutterwave.v4.access-token.'.hash('sha256', $clientId.'|'.$baseUrl);

        return Cache::remember($cacheKey, now()->addSeconds(480), function () use ($clientId, $clientSecret): string {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(10)
                ->retry([100, 300, 500], 100, function (Throwable $exception): bool {
                    return $exception instanceof ConnectionException;
                })
                ->post((string) config('services.flutterwave.token_url'), [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'grant_type' => 'client_credentials',
                ]);

            if (! $response->successful()) {
                $this->throwV4ResponseException('access token', $response);
            }

            $responseData = $response->json();
            $token = is_array($responseData) ? ($responseData['access_token'] ?? null) : null;
            if (! is_string($token) || $token === '') {
                throw new RuntimeException('Flutterwave returned an invalid V4 access token response.');
            }

            return $token;
        });
    }

    private function apiUrl(string $path): string
    {
        return rtrim((string) config('services.flutterwave.api_base_url'), '/').$path;
    }

    private function normalizeStatus(mixed $status): string
    {
        return match ($status) {
            'successful', 'succeeded' => 'successful',
            'failed', 'cancelled', 'declined' => 'failed',
            default => 'pending',
        };
    }

    /**
     * @param  array<string, mixed>  $nextAction
     * @return array<string, mixed>
     */
    private function normalizeNextAction(array $nextAction): array
    {
        if (($nextAction['type'] ?? null) === 'authorize') {
            $nextAction['type'] = match (data_get($nextAction, 'authorization.type')) {
                'pin' => 'requires_pin',
                'otp' => 'requires_otp',
                'avs' => 'requires_additional_fields',
                default => 'authorize',
            };
        }

        return $nextAction;
    }
}
