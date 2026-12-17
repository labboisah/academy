<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordManualPayment
{
    public function __construct(
        private readonly AllocatePayment $allocatePayment,
        private readonly InvoiceCalculator $calculator,
        private readonly EnsureTuitionInstallmentCapacity $installmentCapacity,
        private readonly RecordActivity $activity,
    ) {}

    public function execute(
        User $actor,
        Invoice $invoice,
        string $amount,
        string $method,
        string $reference,
        string $receivedAt,
        ?string $notes = null,
    ): Payment {
        if (! $actor->hasPermissionTo('finance.payments.record')) {
            throw new AuthorizationException;
        }

        $validated = validator([
            'amount' => $amount,
            'method' => $method,
            'reference' => $reference,
            'receivedAt' => $receivedAt,
            'notes' => $notes,
        ], [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'method' => ['required', Rule::in(['cash', 'bank_transfer', 'pos', 'cheque', 'other'])],
            'reference' => [
                'required',
                'string',
                'max:80',
                Rule::unique('payments', 'provider_reference')
                    ->where(fn (Builder $query) => $query->where('provider', 'manual')),
            ],
            'receivedAt' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $invoice, $validated): Payment {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->calculator->execute($lockedInvoice);
            $lockedInvoice->refresh();

            if ($lockedInvoice->status === 'void') {
                throw ValidationException::withMessages([
                    'invoice' => 'A void invoice cannot receive a payment.',
                ]);
            }

            $paymentAmount = BigDecimal::of($validated['amount'])->toScale(2);
            $balance = BigDecimal::of((string) $lockedInvoice->balance);
            if ($paymentAmount->compareTo($balance) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment cannot exceed the invoice balance.',
                ]);
            }

            if ($lockedInvoice->invoice_type === 'tuition') {
                $this->installmentCapacity->assertAvailable($lockedInvoice);
            } else {
                if (! $paymentAmount->isEqualTo($balance)) {
                    throw ValidationException::withMessages([
                        'amount' => 'Only registration invoices can be paid in installments.',
                    ]);
                }

                if ($lockedInvoice->payments()->whereIn('status', ['pending', 'superseded', 'successful'])->exists()) {
                    throw ValidationException::withMessages([
                        'invoice' => 'Resolve the existing payment before recording a full payment for this invoice.',
                    ]);
                }
            }

            $payment = Payment::query()->create([
                'provider' => 'manual',
                'provider_reference' => $validated['reference'],
                'idempotency_key' => 'manual:'.$validated['reference'],
                'currency' => $lockedInvoice->currency,
                'amount' => $paymentAmount->__toString(),
                'status' => 'successful',
                'student_enrolment_id' => $lockedInvoice->student_enrolment_id,
                'invoice_id' => $lockedInvoice->id,
                'application_id' => $lockedInvoice->application_id,
                'provider_metadata' => [
                    'manual_payment' => [
                        'method' => $validated['method'],
                        'received_at' => $validated['receivedAt'],
                        'notes' => $validated['notes'],
                        'recorded_by' => $actor->id,
                    ],
                ],
            ]);

            if ($lockedInvoice->invoice_type === 'application') {
                $this->calculator->execute($lockedInvoice);
            } else {
                $this->allocatePayment->execute($payment, $lockedInvoice, $paymentAmount->__toString());
            }

            $this->activity->execute($actor, 'manual_payment.recorded', $payment, [
                'invoice_number' => $lockedInvoice->invoice_number,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'method' => $validated['method'],
                'reference' => $validated['reference'],
                'received_at' => $validated['receivedAt'],
            ]);

            return $payment->refresh();
        });
    }
}
