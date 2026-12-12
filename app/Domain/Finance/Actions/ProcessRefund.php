<?php

namespace App\Domain\Finance\Actions;

use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessRefund
{
    public function execute(User $actor, Payment $payment, string $amount, string $reason): Refund
    {
        if (! $actor->hasPermissionTo('finance.refunds.approve')) {
            throw new AuthorizationException;
        }

        $amountDecimal = BigDecimal::of($amount);
        if ($amountDecimal->isNegative() || $amountDecimal->isZero()
            || $amountDecimal->compareTo(BigDecimal::of((string) $payment->amount)) > 0) {
            throw ValidationException::withMessages([
                'amount' => 'Refund amount must be positive and cannot exceed the payment.',
            ]);
        }

        return DB::transaction(function () use ($actor, $payment, $amount, $reason) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $payment->status = 'refunded';
            $payment->save();

            $refund = Refund::query()->create([
                'payment_id' => $payment->id,
                'amount' => $amount,
                'status' => 'approved',
                'reason' => $reason,
                'requested_by' => $actor->id,
                'approved_by' => $actor->id,
                'processed_at' => now(),
            ]);

            return $refund;
        });
    }
}
