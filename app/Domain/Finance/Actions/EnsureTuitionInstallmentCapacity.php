<?php

namespace App\Domain\Finance\Actions;

use App\Models\Invoice;
use Illuminate\Validation\ValidationException;

class EnsureTuitionInstallmentCapacity
{
    public const MAX_INSTALLMENTS = 3;

    public function assertAvailable(Invoice $invoice): void
    {
        if ($invoice->invoice_type !== 'tuition') {
            return;
        }

        $usedSlots = $invoice->payments()
            ->whereIn('status', ['pending', 'superseded', 'successful'])
            ->count();

        if ($usedSlots >= self::MAX_INSTALLMENTS) {
            throw ValidationException::withMessages([
                'amount' => 'This registration invoice has reached its three-payment limit.',
            ]);
        }
    }
}
