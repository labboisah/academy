<?php

namespace App\Domain\Finance\Actions;

use App\Models\Invoice;
use App\Models\Payment;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordVerifiedPayment
{
    public function __construct(
        private readonly AllocatePayment $allocatePayment,
        private readonly InvoiceCalculator $calculator,
    ) {}

    public function execute(
        string $provider,
        string $providerReference,
        string $amount,
        string $currency,
        ?int $studentEnrolmentId,
        array $metadata = [],
    ): Payment {
        $amountDecimal = BigDecimal::of($amount);
        if ($amountDecimal->isNegative() || $amountDecimal->isZero()) {
            throw ValidationException::withMessages(['amount' => 'Payment amount must be positive.']);
        }

        return DB::transaction(function () use ($provider, $providerReference, $amount, $amountDecimal, $currency, $studentEnrolmentId, $metadata) {
            $existingPayment = Payment::query()
                ->where('provider', $provider)
                ->where('provider_reference', $providerReference)
                ->first();
            $invoice = $existingPayment?->invoice_id
                ? Invoice::query()->lockForUpdate()->findOrFail($existingPayment->invoice_id)
                : null;
            $payment = Payment::query()
                ->where('provider', $provider)
                ->where('provider_reference', $providerReference)
                ->lockForUpdate()
                ->first();

            if ($payment) {
                if (! BigDecimal::of((string) $payment->amount)->isEqualTo($amountDecimal)
                    || $payment->currency !== $currency
                    || $payment->student_enrolment_id !== $studentEnrolmentId) {
                    throw ValidationException::withMessages([
                        'payment' => 'The verified payment does not match the initiated payment.',
                    ]);
                }

                if ($payment->status === 'successful') {
                    return $payment;
                }

                if (! in_array($payment->status, ['pending', 'superseded'], true)) {
                    throw ValidationException::withMessages([
                        'payment' => 'This payment is no longer pending.',
                    ]);
                }

                $payment->update([
                    'status' => 'successful',
                    'student_enrolment_id' => $studentEnrolmentId,
                    'provider_metadata' => array_merge($payment->provider_metadata ?? [], $metadata),
                ]);

                if ($payment->invoice_id) {
                    $invoice ??= Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);
                    if ($invoice->student_enrolment_id !== $payment->student_enrolment_id) {
                        throw ValidationException::withMessages([
                            'payment' => 'The payment is not linked to the invoice enrolment.',
                        ]);
                    }
                    $balance = BigDecimal::of($this->calculator->execute($invoice)['balance']);
                    $allocationAmount = $balance->compareTo($amountDecimal) < 0
                        ? $balance
                        : $amountDecimal;

                    if ($allocationAmount->isPositive()) {
                        $this->allocatePayment->execute(
                            $payment,
                            $invoice,
                            $allocationAmount->toScale(2)->__toString(),
                        );
                    }
                }

                return $payment->refresh();
            }

            $payment = Payment::query()->create([
                'provider' => $provider,
                'provider_reference' => $providerReference,
                'idempotency_key' => $provider.':'.$providerReference,
                'currency' => $currency,
                'amount' => $amount,
                'status' => 'successful',
                'student_enrolment_id' => $studentEnrolmentId,
                'provider_metadata' => $metadata,
            ]);

            return $payment;
        });
    }
}
