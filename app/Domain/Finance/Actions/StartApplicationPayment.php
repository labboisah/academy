<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Providers\FlutterwaveProvider;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StartApplicationPayment
{
    public function __construct(
        private readonly FlutterwaveProvider $flutterwave,
        private readonly ReconcileApplicationPayment $reconcilePayment,
    ) {}

    /**
     * @param  array<string, mixed>  $customerDetails
     * @param  array<string, mixed>  $paymentMethod
     * @return array{
     *     payment_id: int,
     *     reference: string,
     *     checkout_url: ?string,
     *     status: string,
     *     transaction_id: string,
     *     next_action: array<string, mixed>
     * }
     */
    public function execute(
        User $actor,
        Application $application,
        array $customerDetails,
        array $paymentMethod,
    ): array {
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

        $hostedCheckout = in_array(
            (string) config('services.flutterwave.checkout_mode', 'v3'),
            ['hosted', 'v3'],
            true,
        );
        if (! $hostedCheckout
            && ((string) config('services.flutterwave.client_id') === ''
                || (string) config('services.flutterwave.client_secret') === '')) {
            throw new RuntimeException('Flutterwave V4 application payments are not configured.');
        }
        if ($hostedCheckout && (string) config('services.flutterwave.secret') === '') {
            throw new RuntimeException('Flutterwave hosted checkout is not configured.');
        }

        $validatedCustomer = $hostedCheckout
            ? $customerDetails
            : Validator::make($customerDetails, [
                'name.first' => ['required', 'string', 'max:80'],
                'name.last' => ['required', 'string', 'max:80'],
                'phone.country_code' => ['required', 'regex:/^\d{1,4}$/'],
                'phone.number' => ['required', 'regex:/^\d{7,15}$/'],
            ])->validate();

        $method = $paymentMethod['type'] ?? null;
        if (! is_string($method)
            || (! $hostedCheckout
                && ! FlutterwaveProvider::supportsMethod($method, $application->fee_currency))) {
            throw ValidationException::withMessages([
                'paymentMethod' => 'This payment method is not available for the application fee currency.',
            ]);
        }

        $paymentMethod = Validator::make($paymentMethod, $hostedCheckout ? [
            'type' => ['required', 'in:hosted,v3'],
        ] : match ($method) {
            'hosted' => ['type' => ['required', 'in:hosted']],
            'card' => [
                'type' => ['required', 'in:card'],
                'card.nonce' => ['required', 'regex:/^[A-Za-z0-9]{12}$/'],
                'card.encrypted_card_number' => ['required', 'regex:/^[A-Za-z0-9+\/=]+$/', 'max:512'],
                'card.encrypted_expiry_month' => ['required', 'regex:/^[A-Za-z0-9+\/=]+$/', 'max:512'],
                'card.encrypted_expiry_year' => ['required', 'regex:/^[A-Za-z0-9+\/=]+$/', 'max:512'],
                'card.encrypted_cvv' => ['required', 'regex:/^[A-Za-z0-9+\/=]+$/', 'max:512'],
            ],
            'mobile_money' => [
                'type' => ['required', 'in:mobile_money'],
                'mobile_money.country_code' => ['required', 'regex:/^\d{1,4}$/'],
                'mobile_money.network' => ['required', 'string', 'max:50'],
                'mobile_money.phone_number' => ['required', 'regex:/^\d{7,15}$/'],
            ],
            'ussd' => [
                'type' => ['required', 'in:ussd'],
                'ussd.account_bank' => ['required', 'string', 'max:10'],
            ],
            'opay' => ['type' => ['required', 'in:opay']],
            'bank_transfer' => ['type' => ['required', 'in:bank_transfer']],
            default => ['type' => ['required', 'in:card,bank_transfer,mobile_money,opay,ussd']],
        })->validate();

        if ($method === 'card' && (string) config('services.flutterwave.encryption_key') === '') {
            throw new RuntimeException('Flutterwave V4 card encryption is not configured.');
        }

        $payment = DB::transaction(function () use ($application, $method): Payment {
            $lockedApplication = Application::query()->lockForUpdate()->findOrFail($application->id);
            $invoice = Invoice::query()
                ->where('application_id', $lockedApplication->id)
                ->where('invoice_type', 'application')
                ->lockForUpdate()
                ->latest('id')
                ->first();
            $payableAmount = $invoice
                ? (string) $invoice->total
                : (string) $lockedApplication->application_fee;
            if ($lockedApplication->status !== 'Awaiting Payment'
                || BigDecimal::of($payableAmount)->isZero()
                || BigDecimal::of($payableAmount)->isNegative()) {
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
                if (($payment->provider_metadata['payment_method'] ?? null) === $method
                    && BigDecimal::of((string) $payment->amount)->isEqualTo($payableAmount)) {
                    return $payment;
                }

                $payment->update(['status' => 'superseded']);
            }

            return Payment::query()->create([
                'provider' => 'flutterwave',
                'provider_reference' => 'KBA-APP-PAY-'.Str::upper((string) Str::ulid()),
                'idempotency_key' => 'application:'.$lockedApplication->id.':'.Str::uuid(),
                'currency' => $lockedApplication->fee_currency,
                'amount' => $payableAmount,
                'status' => 'pending',
                'application_id' => $lockedApplication->id,
                'invoice_id' => $invoice?->id,
                'provider_metadata' => [
                    'payment_method' => $method,
                    'invoice_total' => $payableAmount,
                ],
            ]);
        });

        $existingCheckoutUrl = $payment->provider_metadata['checkout_url'] ?? null;
        $existingTransactionId = $payment->provider_metadata['transaction_id'] ?? null;
        $existingNextAction = $payment->provider_metadata['next_action'] ?? null;
        if (is_string($existingTransactionId)) {
            return [
                'payment_id' => $payment->id,
                'reference' => $payment->provider_reference,
                'checkout_url' => is_string($existingCheckoutUrl) ? $existingCheckoutUrl : null,
                'status' => 'pending',
                'transaction_id' => $existingTransactionId,
                'next_action' => is_array($existingNextAction) ? $existingNextAction : [],
            ];
        }

        $checkout = $this->flutterwave->initializeCheckout(
            $payment->provider_reference,
            (string) $payment->amount,
            $payment->currency,
            $actor->email,
            route('admissions.application-payments.return', $payment),
            $validatedCustomer,
            $paymentMethod,
            $payment->idempotency_key,
        );

        if (($checkout['next_action']['type'] ?? null) === 'requires_additional_fields'
            && data_get($checkout['next_action'], 'authorization.type') === 'avs') {
            $authorization = $this->flutterwave->authorizeCharge(
                $checkout['transaction_id'],
                [
                    'type' => 'avs',
                    'avs' => ['address' => $validatedCustomer['address']],
                ],
            );
            $checkout['status'] = $authorization['status'];
            $checkout['next_action'] = $authorization['next_action'];
            $checkout['checkout_url'] = data_get($authorization['next_action'], 'redirect_url.url');
        }

        if ($checkout['reference'] !== $payment->provider_reference) {
            throw new RuntimeException('Flutterwave returned a different application payment reference.');
        }

        $payment->update([
            'provider_metadata' => array_merge($payment->provider_metadata ?? [], [
                'checkout_url' => $checkout['checkout_url'],
                'transaction_id' => $checkout['transaction_id'],
                'verification_reference' => $checkout['verification_reference'] ?? $payment->provider_reference,
                'next_action' => $checkout['next_action'],
            ]),
        ]);

        if ($checkout['status'] === 'successful') {
            $payment = $this->reconcilePayment->execute($payment, $checkout['transaction_id']);
        }

        return [
            'payment_id' => $payment->id,
            'reference' => $payment->provider_reference,
            'checkout_url' => $checkout['checkout_url'],
            'status' => $payment->status,
            'transaction_id' => $checkout['transaction_id'],
            'verification_reference' => $checkout['verification_reference'] ?? $payment->provider_reference,
            'next_action' => $checkout['next_action'],
        ];
    }
}
