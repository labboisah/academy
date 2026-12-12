<?php

namespace App\Domain\Finance\Actions;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class MarkPendingPaymentFailed
{
    public function execute(string $provider, string $providerReference): Payment
    {
        return DB::transaction(function () use ($provider, $providerReference) {
            $payment = Payment::query()
                ->where('provider', $provider)
                ->where('provider_reference', $providerReference)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($payment->status, ['pending', 'superseded'], true)) {
                $payment->update(['status' => 'failed']);
            }

            return $payment->refresh();
        });
    }
}
