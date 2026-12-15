<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\Invoice;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoidInvoice
{
    public function __construct(
        private readonly InvoiceCalculator $calculator,
        private readonly RecordActivity $activity,
    ) {}

    public function execute(User $actor, Invoice $invoice, string $reason): Invoice
    {
        if (! $actor->hasPermissionTo('finance.invoices.manage')) {
            throw new AuthorizationException;
        }

        validator(['reason' => $reason], [
            'reason' => ['required', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $invoice, $reason): Invoice {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->calculator->execute($lockedInvoice);
            $lockedInvoice->refresh();

            if ($lockedInvoice->invoice_type === 'application') {
                throw ValidationException::withMessages([
                    'invoice' => 'Application invoices cannot be voided from this screen.',
                ]);
            }

            if ($lockedInvoice->status === 'void') {
                throw ValidationException::withMessages([
                    'invoice' => 'This invoice has already been voided.',
                ]);
            }

            if (BigDecimal::of((string) $lockedInvoice->paid_amount)->isPositive()
                || $lockedInvoice->allocations()->exists()
                || $lockedInvoice->payments()->whereIn('status', ['pending', 'superseded', 'successful'])->exists()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Only unpaid invoices without active or successful payments can be voided.',
                ]);
            }

            $lockedInvoice->update([
                'status' => 'void',
                'voided_by' => $actor->id,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);
            $this->calculator->execute($lockedInvoice);
            $this->activity->execute($actor, 'invoice.voided', $lockedInvoice, [
                'invoice_number' => $lockedInvoice->invoice_number,
                'reason' => $reason,
            ]);

            return $lockedInvoice->refresh();
        });
    }
}
