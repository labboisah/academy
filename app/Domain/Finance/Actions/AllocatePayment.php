<?php

namespace App\Domain\Finance\Actions;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AllocatePayment
{
    public function __construct(private readonly InvoiceCalculator $calculator) {}

    public function execute(Payment $payment, Invoice $invoice, string $amount): PaymentAllocation
    {
        $allocationAmount = BigDecimal::of($amount);
        if ($allocationAmount->isNegative() || $allocationAmount->isZero()) {
            throw ValidationException::withMessages(['amount' => 'Allocation amount must be positive.']);
        }

        return DB::transaction(function () use ($payment, $invoice, $allocationAmount) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'successful') {
                throw ValidationException::withMessages([
                    'payment' => 'Only successful payments can be allocated.',
                ]);
            }
            $this->calculator->execute($invoice);
            $invoice->refresh();

            $balance = BigDecimal::of((string) $invoice->balance);
            $available = BigDecimal::of((string) $payment->amount)->minus(
                BigDecimal::of((string) $payment->allocations()->sum('amount'))
            );

            if ($allocationAmount->compareTo($balance) > 0
                || $allocationAmount->compareTo($available) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Allocation exceeds invoice balance or available payment amount.',
                ]);
            }

            $allocation = PaymentAllocation::query()->updateOrCreate(
                ['payment_id' => $payment->id, 'invoice_id' => $invoice->id],
                ['amount' => $allocationAmount->__toString()],
            );

            $this->calculator->execute($invoice);

            return $allocation;
        });
    }
}
