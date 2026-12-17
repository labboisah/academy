<?php

namespace App\Domain\Finance\Actions;

use App\Models\StudentEnrolment;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;

class SummarizeRegistrationInvoices
{
    /**
     * @return Collection<int, object{currency: string, invoice_count: int, total: string, paid_amount: string, balance: string}>
     */
    public function execute(?StudentEnrolment $enrolment): Collection
    {
        if ($enrolment === null) {
            return collect();
        }

        return $enrolment->invoices()
            ->where('invoice_type', 'tuition')
            ->where('status', '!=', 'void')
            ->select('currency')
            ->selectRaw(
                'COUNT(*) as invoice_count, SUM(total) as total, SUM(paid_amount) as paid_amount, SUM(balance) as balance',
            )
            ->groupBy('currency')
            ->orderBy('currency')
            ->get()
            ->map(static fn (object $summary): object => (object) [
                'currency' => $summary->currency,
                'invoice_count' => (int) $summary->invoice_count,
                'total' => (string) BigDecimal::of((string) $summary->total)->toScale(2),
                'paid_amount' => (string) BigDecimal::of((string) $summary->paid_amount)->toScale(2),
                'balance' => (string) BigDecimal::of((string) $summary->balance)->toScale(2),
            ]);
    }
}
