<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Providers\FlutterwaveProvider;
use App\Models\Application;
use App\Models\Payment;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StartApplicationPayment
{
    public function __construct(private readonly FlutterwaveProvider $flutterwave) {}

    public function execute(User $actor, Application $application): string
    {
        if ($actor->status !== 'active') {
            throw new AuthorizationException;
        }

        if ($application->user_id !== $actor->id) {
            throw new AuthorizationException;
        }

        if ($application->status !== 'Awaiting Payment') {
            throw ValidationException::withMessages([
                'application' => 'Application payment is not available in its current state.',
            ]);
        }

        if ((string) config('services.flutterwave.secret') === '') {
            throw new RuntimeException('Flutterwave application payments are not configured.');
        }

        $payment = DB::transaction(function () use ($application): Payment {
            $lockedApplication = Application::query()->lockForUpdate()->findOrFail($application->id);
            if ($lockedApplication->status !== 'Awaiting Payment'
                || BigDecimal::of((string) $lockedApplication->application_fee)->isZero()
                || BigDecimal::of((string) $lockedApplication->application_fee)->isNegative()) {
                throw ValidationException::withMessages([
                    'application' => 'Application payment is not available in its current state.',
                ]);
            }

            $payment = Payment::query()
                ->where('application_id', $lockedApplication->id)
                ->where('provider', 'flutterwave')
                ->where('status', 'pending')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($payment) {
                return $payment;
            }

            return Payment::query()->create([
                'provider' => 'flutterwave',
                'provider_reference' => 'KBA-APP-PAY-'.Str::upper((string) Str::ulid()),
                'idempotency_key' => 'application:'.$lockedApplication->id.':'.Str::uuid(),
                'currency' => $lockedApplication->fee_currency,
                'amount' => $lockedApplication->application_fee,
                'status' => 'pending',
                'application_id' => $lockedApplication->id,
                'provider_metadata' => [],
            ]);
        });

        $checkoutUrl = $payment->provider_metadata['checkout_url'] ?? null;
        if (is_string($checkoutUrl) && $checkoutUrl !== '') {
            return $checkoutUrl;
        }

        $checkout = $this->flutterwave->initializeCheckout(
            $payment->provider_reference,
            (string) $payment->amount,
            $payment->currency,
            $actor->email,
            route('admissions.application-payments.return', $payment),
        );

        if ($checkout['reference'] !== $payment->provider_reference) {
            throw new RuntimeException('Flutterwave returned a different application payment reference.');
        }

        $payment->update([
            'provider_metadata' => array_merge($payment->provider_metadata ?? [], [
                'checkout_url' => $checkout['checkout_url'],
            ]),
        ]);

        return $checkout['checkout_url'];
    }
}
