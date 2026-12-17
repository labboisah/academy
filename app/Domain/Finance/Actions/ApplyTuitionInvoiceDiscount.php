<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\Discount;
use App\Models\Invoice;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplyTuitionInvoiceDiscount
{
    public function __construct(
        private readonly InvoiceCalculator $calculator,
        private readonly RecordActivity $activity,
    ) {}

    public function execute(User $actor, Invoice $invoice, string $percentage, string $reason): Invoice
    {
        if (! $actor->hasPermissionTo('finance.invoices.manage')) {
            throw new AuthorizationException;
        }

        $validated = validator([
            'percentage' => $percentage,
            'reason' => $reason,
        ], [
            'percentage' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100'],
            'reason' => ['required', 'string', 'max:255'],
        ])->validate();

        return DB::transaction(function () use ($actor, $invoice, $validated): Invoice {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->calculator->execute($lockedInvoice);
            $lockedInvoice->refresh();

            if ($lockedInvoice->invoice_type !== 'tuition') {
                throw ValidationException::withMessages([
                    'invoice' => 'Only registration invoices can receive a discount.',
                ]);
            }

            if ($lockedInvoice->status === 'void') {
                throw ValidationException::withMessages([
                    'invoice' => 'Voided invoices cannot receive a discount.',
                ]);
            }

            if (BigDecimal::of((string) $lockedInvoice->balance)->isZero()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Only registration invoices with an outstanding balance can receive a discount.',
                ]);
            }

            if ($lockedInvoice->payments()->whereIn('status', ['pending', 'superseded'])->exists()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Resolve pending or superseded provider checkouts before applying a discount.',
                ]);
            }

            $percentageValue = BigDecimal::of($validated['percentage'])->toScale(2);
            $subtotal = BigDecimal::of((string) $lockedInvoice->subtotal);
            $discountAmount = $subtotal
                ->multipliedBy($percentageValue)
                ->dividedBy(100, 2, RoundingMode::HalfUp);
            $availableDiscount = $subtotal->minus(
                BigDecimal::of((string) $lockedInvoice->discount_total)
            );

            if ($discountAmount->isZero()) {
                throw ValidationException::withMessages([
                    'percentage' => 'This percentage does not produce a discount at the invoice amount.',
                ]);
            }

            if ($discountAmount->compareTo($availableDiscount) > 0) {
                throw ValidationException::withMessages([
                    'percentage' => 'The discount cannot exceed the remaining invoice subtotal.',
                ]);
            }

            $discount = Discount::query()->create([
                'invoice_id' => $lockedInvoice->id,
                'reason' => $validated['reason'],
                'discount_type' => 'percentage',
                'amount' => $percentageValue->__toString(),
                'approved_by' => $actor->id,
            ]);

            $this->calculator->execute($lockedInvoice);
            $lockedInvoice->refresh();

            if (BigDecimal::of((string) $lockedInvoice->paid_amount)
                ->compareTo(BigDecimal::of((string) $lockedInvoice->total)) > 0) {
                throw ValidationException::withMessages([
                    'percentage' => 'The discount cannot reduce the payable total below the amount already paid.',
                ]);
            }

            $this->activity->execute($actor, 'tuition_invoice.discount_applied', $discount, [
                'invoice_number' => $lockedInvoice->invoice_number,
                'percentage' => $percentageValue->__toString(),
                'discount_amount' => $discountAmount->toScale(2, RoundingMode::HalfUp)->__toString(),
                'reason' => $validated['reason'],
            ]);

            return $lockedInvoice->refresh();
        });
    }
}
