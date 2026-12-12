<?php

namespace App\Providers;

use App\Domain\Finance\Contracts\PaymentProvider;
use App\Domain\Finance\Providers\FlutterwaveProvider;
use App\Domain\Finance\Providers\PaystackProvider;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentProvider::class, function () {
            return match (config('finance.default_provider', 'paystack')) {
                'flutterwave' => new FlutterwaveProvider,
                default => new PaystackProvider,
            };
        });
    }
}
