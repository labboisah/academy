<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Providers\FlutterwaveProvider;
use App\Domain\Finance\Providers\PaystackProvider;
use App\Models\Payment;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ReconcilePayment
{
    public function __construct(
        private readonly PaystackProvider $paystack,
        private readonly FlutterwaveProvider $flutterwave,
        private readonly MarkPendingPaymentFailed $markPendingPaymentFailed,
        private readonly RecordVerifiedPayment $recordVerifiedPayment,
    ) {}

    public function execute(Payment $payment, ?string $verificationReference = null): Payment
    {
        if (! in_array($payment->status, ['pending', 'superseded'], true)) {
            return $payment;
        }

        $provider = match ($payment->provider) {
            'paystack' => $this->paystack,
            'flutterwave' => $this->flutterwave,
            default => throw new RuntimeException('The payment provider is not supported.'),
        };
        $verified = $provider->verify($verificationReference ?? $payment->provider_reference);

        $expectedReference = $payment->provider === 'flutterwave'
            ? ($payment->provider_metadata['verification_reference'] ?? $payment->provider_reference)
            : $payment->provider_reference;
        if (($verified['reference'] ?? null) !== $expectedReference) {
            throw ValidationException::withMessages([
                'payment' => 'The provider verification did not match the payment reference.',
            ]);
        }

        if (($verified['status'] ?? null) === 'failed') {
            return $this->markPendingPaymentFailed->execute(
                $payment->provider,
                $payment->provider_reference,
            );
        }

        if (($verified['status'] ?? null) === 'pending') {
            return $payment;
        }

        if (($verified['status'] ?? null) !== 'successful'
            || ! is_string($verified['amount'] ?? null)
            || ! is_string($verified['currency'] ?? null)) {
            throw ValidationException::withMessages([
                'payment' => 'The provider returned an incomplete payment verification.',
            ]);
        }

        return $this->recordVerifiedPayment->execute(
            $payment->provider,
            $payment->provider_reference,
            $verified['amount'],
            $verified['currency'],
            $payment->student_enrolment_id,
        );
    }
}
