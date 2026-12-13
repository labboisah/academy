<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Providers\FlutterwaveProvider;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class AuthorizeApplicationPayment
{
    public function __construct(
        private readonly FlutterwaveProvider $flutterwave,
        private readonly ReconcileApplicationPayment $reconcilePayment,
    ) {}

    /**
     * @param  array<string, mixed>  $authorization
     * @return array{
     *     payment_id: int,
     *     status: string,
     *     transaction_id: string,
     *     checkout_url: ?string,
     *     next_action: array<string, mixed>
     * }
     */
    public function execute(User $actor, Payment $payment, array $authorization): array
    {
        if ($payment->application_id === null || $payment->provider !== 'flutterwave') {
            throw ValidationException::withMessages([
                'payment' => 'This is not a Flutterwave application payment.',
            ]);
        }

        if ($payment->application?->user_id !== $actor->id) {
            throw new AuthorizationException;
        }

        if ($payment->status !== 'pending') {
            throw ValidationException::withMessages([
                'payment' => 'This application payment is no longer pending.',
            ]);
        }

        $chargeId = $payment->provider_metadata['transaction_id'] ?? null;
        if (! is_string($chargeId) || ! str_starts_with($chargeId, 'chg_')) {
            throw ValidationException::withMessages([
                'payment' => 'This application payment does not have an authorizable charge.',
            ]);
        }

        $authorizationType = $authorization['type'] ?? null;
        $expectedType = match ($payment->provider_metadata['next_action']['type'] ?? null) {
            'requires_pin' => 'pin',
            'requires_otp' => 'otp',
            default => null,
        };
        if (($payment->provider_metadata['payment_method'] ?? null) !== 'card'
            || $authorizationType !== $expectedType) {
            throw ValidationException::withMessages([
                'payment' => 'The requested payment authorization does not match the current challenge.',
            ]);
        }

        if ($authorizationType === 'pin'
            && (! is_array($authorization['pin'] ?? null)
                || ! preg_match('/^[A-Za-z0-9]{12}$/', (string) ($authorization['pin']['nonce'] ?? ''))
                || ! preg_match('/^[A-Za-z0-9+\/=]+$/', (string) ($authorization['pin']['encrypted_pin'] ?? '')))) {
            throw ValidationException::withMessages([
                'payment' => 'The encrypted card PIN is invalid.',
            ]);
        }

        if ($authorizationType === 'otp'
            && (! is_array($authorization['otp'] ?? null)
                || ! preg_match('/^\d{4,8}$/', (string) ($authorization['otp']['code'] ?? '')))) {
            throw ValidationException::withMessages([
                'payment' => 'The one-time passcode is invalid.',
            ]);
        }

        $authorizationResult = $this->flutterwave->authorizeCharge($chargeId, $authorization);
        $nextAction = $authorizationResult['next_action'];
        $payment->update([
            'provider_metadata' => array_merge($payment->provider_metadata ?? [], [
                'next_action' => $nextAction,
            ]),
        ]);

        $checkoutUrl = data_get($nextAction, 'redirect_url.url');
        if (is_string($checkoutUrl) && $checkoutUrl !== '') {
            return [
                'payment_id' => $payment->id,
                'status' => 'pending',
                'transaction_id' => $chargeId,
                'checkout_url' => $checkoutUrl,
                'next_action' => $nextAction,
            ];
        }

        $payment = $this->reconcilePayment->execute($payment, $chargeId);

        return [
            'payment_id' => $payment->id,
            'status' => $payment->status,
            'transaction_id' => $chargeId,
            'checkout_url' => null,
            'next_action' => $nextAction,
        ];
    }
}
