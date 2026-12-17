<?php

namespace App\Domain\Finance\Actions;

use App\Models\Discount;
use App\Models\Invoice;
use App\Models\PaymentSetting;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class InvoiceCalculator
{
    private function paymentSettings(): PaymentSetting
    {
        return PaymentSetting::query()->firstOrCreate([], [
            'gateway_charge_percentage' => '2.00',
            'gateway_vat_percentage' => '7.50',
            'academy_profit_percentage' => '20.00',
            'academy_vat_percentage' => '7.50',
        ]);
    }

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
            $discountAmount = BigDecimal::of((string) $discountRecord->amount);

            if ($discountRecord->discount_type === 'percentage') {
                $discountAmount = $subtotal
                    ->multipliedBy($discountAmount)
                    ->dividedBy(100, 2, RoundingMode::HalfUp);
            }

            $discount = $discount->plus($discountAmount);
        }

        $paid = BigDecimal::of('0');
        foreach ($invoice->allocations()->get() as $allocation) {
            $paid = $paid->plus(BigDecimal::of((string) $allocation->amount));
        }
        if ($invoice->invoice_type === 'application') {
            foreach ($invoice->payments()->where('status', 'successful')->get() as $payment) {
                $paid = $paid->plus(BigDecimal::of((string) $payment->amount));
            }
        }

        $total = $subtotal->minus($discount);
        if ($total->isNegative()) {
            $total = BigDecimal::of('0');
        }

        $gatewayChargePercentage = $invoice->gateway_charge_percentage !== null
            ? BigDecimal::of((string) $invoice->gateway_charge_percentage)
            : BigDecimal::of((string) $this->paymentSettings()->gateway_charge_percentage);
        $gatewayVatPercentage = $invoice->gateway_vat_percentage !== null
            ? BigDecimal::of((string) $invoice->gateway_vat_percentage)
            : BigDecimal::of((string) $this->paymentSettings()->gateway_vat_percentage);
        $academyProfitPercentage = $invoice->academy_profit_percentage !== null
            ? BigDecimal::of((string) $invoice->academy_profit_percentage)
            : BigDecimal::of((string) $this->paymentSettings()->academy_profit_percentage);
        $academyVatPercentage = $invoice->academy_vat_percentage !== null
            ? BigDecimal::of((string) $invoice->academy_vat_percentage)
            : BigDecimal::of((string) $this->paymentSettings()->academy_vat_percentage);

        $gatewayCharge = $total
            ->multipliedBy($gatewayChargePercentage)
            ->dividedBy(100, 2, RoundingMode::HalfUp);
        $gatewayVat = $gatewayCharge
            ->multipliedBy($gatewayVatPercentage)
            ->dividedBy(100, 2, RoundingMode::HalfUp);
        $transactionCharges = $gatewayCharge->plus($gatewayVat)
            ->toScale(2, RoundingMode::HalfUp);
        $academyProfit = $total
            ->multipliedBy($academyProfitPercentage)
            ->dividedBy(100, 2, RoundingMode::HalfUp);
        $academyVat = $academyProfit
            ->multipliedBy($academyVatPercentage)
            ->dividedBy(100, 2, RoundingMode::HalfUp);
        $payableTotal = $total
            ->plus($transactionCharges)
            ->plus($academyVat)
            ->toScale(2, RoundingMode::HalfUp);

        $isVoided = $invoice->status === 'void';
        $balance = $isVoided ? BigDecimal::of('0') : $payableTotal->minus($paid);
        if ($balance->isNegative()) {
            $balance = BigDecimal::of('0');
        }

        $values = [
            'subtotal' => $subtotal->toScale(2, RoundingMode::Down)->__toString(),
            'discount_total' => $discount->toScale(2, RoundingMode::Down)->__toString(),
            'gateway_charge' => $gatewayCharge->toScale(2, RoundingMode::HalfUp)->__toString(),
            'gateway_vat' => $gatewayVat->toScale(2, RoundingMode::HalfUp)->__toString(),
            'transaction_charges' => $transactionCharges->toScale(2, RoundingMode::HalfUp)->__toString(),
            'academy_profit' => $academyProfit->toScale(2, RoundingMode::HalfUp)->__toString(),
            'academy_vat' => $academyVat->toScale(2, RoundingMode::HalfUp)->__toString(),
            'gateway_charge_percentage' => $gatewayChargePercentage->toScale(2, RoundingMode::Down)->__toString(),
            'gateway_vat_percentage' => $gatewayVatPercentage->toScale(2, RoundingMode::Down)->__toString(),
            'academy_profit_percentage' => $academyProfitPercentage->toScale(2, RoundingMode::Down)->__toString(),
            'academy_vat_percentage' => $academyVatPercentage->toScale(2, RoundingMode::Down)->__toString(),
            'total' => $payableTotal->toScale(2, RoundingMode::HalfUp)->__toString(),
            'paid_amount' => $paid->toScale(2, RoundingMode::Down)->__toString(),
            'balance' => $balance->toScale(2, RoundingMode::Down)->__toString(),
        ];

        $invoice->forceFill($values);
        $invoice->status = $isVoided
            ? 'void'
            : ($balance->isZero() ? 'paid' : ($paid->isZero() ? 'pending' : 'partial'));
        $invoice->save();

        return $values;
    }
}
