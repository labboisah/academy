<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Providers\FlutterwaveProvider;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\Payment;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReconcileApplicationPayment
{
    public function __construct(private readonly FlutterwaveProvider $flutterwave) {}

    public function execute(Payment $payment, string $transactionId): Payment
    {
        if ($payment->application_id === null || $payment->provider !== 'flutterwave') {
            throw ValidationException::withMessages([
                'payment' => 'This is not a Flutterwave application payment.',
            ]);
        }

        if ($payment->status === 'successful' || $payment->status === 'failed') {
            return $payment;
        }

        if (! in_array($payment->status, ['pending', 'superseded'], true)) {
            throw ValidationException::withMessages([
                'payment' => 'This application payment cannot be reconciled.',
            ]);
        }

        $verified = $this->flutterwave->verify($transactionId);
        $expectedReference = $payment->provider_metadata['verification_reference']
            ?? $payment->provider_reference;
        if (($verified['reference'] ?? null) !== $expectedReference) {
            throw ValidationException::withMessages([
                'payment' => 'Flutterwave verification did not match the application payment reference.',
            ]);
        }

        if (($verified['status'] ?? null) === 'failed') {
            return DB::transaction(function () use ($payment): Payment {
                $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
                if ($lockedPayment->status === 'pending') {
                    $lockedPayment->update(['status' => 'failed']);
                }

                return $lockedPayment->refresh();
            });
        }

        if (($verified['status'] ?? null) === 'pending') {
            return $payment;
        }

        if (($verified['status'] ?? null) !== 'successful'
            || ! is_string($verified['amount'] ?? null)
            || ! is_string($verified['currency'] ?? null)
            || ! BigDecimal::of((string) $verified['amount'])->isEqualTo((string) $payment->amount)
            || $verified['currency'] !== $payment->currency) {
            throw ValidationException::withMessages([
                'payment' => 'Flutterwave payment amount or currency does not match the application fee.',
            ]);
        }

        return DB::transaction(function () use ($payment, $verified): Payment {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($lockedPayment->status === 'successful') {
                return $lockedPayment;
            }

            if (! in_array($lockedPayment->status, ['pending', 'superseded'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This application payment is no longer pending.',
                ]);
            }

            $application = Application::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->application_id);

            $lockedPayment->update([
                'status' => 'successful',
                'provider_metadata' => array_merge($lockedPayment->provider_metadata ?? [], [
                    'transaction_id' => $verified['transaction_id'] ?? null,
                ]),
            ]);

            if ($lockedPayment->invoice_id !== null) {
                $invoice = Invoice::query()->lockForUpdate()->findOrFail($lockedPayment->invoice_id);
                $invoice->forceFill([
                    'paid_amount' => (string) $lockedPayment->amount,
                    'balance' => '0.00',
                    'status' => 'paid',
                ])->save();
            }

            if ($application->status === 'Awaiting Payment') {
                $application->update([
                    'status' => 'In Progress',
                    'paid_at' => now(),
                ]);
                $application->histories()->create([
                    'from_status' => 'Awaiting Payment',
                    'to_status' => 'In Progress',
                    'actor_id' => $application->user_id,
                    'created_at' => now(),
                ]);
            }

            return $lockedPayment->refresh();
        });
    }
}
