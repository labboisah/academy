<?php

namespace App\Domain\Finance\Actions;

use App\Models\Discount;
use App\Models\Invoice;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class InvoiceCalculator
{
    public function execute(Invoice $invoice): array
    {
        $subtotal = BigDecimal::of('0');
        foreach ($invoice->items()->get() as $item) {
            $subtotal = $subtotal->plus(
                BigDecimal::of((string) $item->quantity)
                    ->multipliedBy(BigDecimal::of((string) $item->unit_amount))
            );
        }

        $discount = BigDecimal::of('0');
        foreach (Discount::query()->where('invoice_id', $invoice->id)->get() as $discountRecord) {
            $discount = $discount->plus(BigDecimal::of((string) $discountRecord->amount));
        }

        $paid = BigDecimal::of('0');
        foreach ($invoice->allocations()->get() as $allocation) {
            $paid = $paid->plus(BigDecimal::of((string) $allocation->amount));
        }

        $total = $subtotal->minus($discount);
        if ($total->isNegative()) {
            $total = BigDecimal::of('0');
        }
        $balance = $total->minus($paid);
        if ($balance->isNegative()) {
            $balance = BigDecimal::of('0');
        }

        $values = [
            'subtotal' => $subtotal->toScale(2, RoundingMode::Down)->__toString(),
            'discount_total' => $discount->toScale(2, RoundingMode::Down)->__toString(),
            'total' => $total->toScale(2, RoundingMode::Down)->__toString(),
            'paid_amount' => $paid->toScale(2, RoundingMode::Down)->__toString(),
            'balance' => $balance->toScale(2, RoundingMode::Down)->__toString(),
        ];

        $invoice->forceFill($values);
        $invoice->status = $balance->isZero() ? 'paid' : ($paid->isZero() ? 'pending' : 'partial');
        $invoice->save();

        return $values;
    }
}
