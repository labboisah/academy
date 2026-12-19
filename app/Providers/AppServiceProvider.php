<?php

namespace App\Providers;

use App\Domain\Communication\Contracts\SmsProvider;
use App\Domain\Communication\Providers\BulkSmsNigeriaProvider;
use App\Listeners\CheckApplicationReadiness;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsProvider::class, BulkSmsNigeriaProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(DiagnosingHealth::class, CheckApplicationReadiness::class);
        Notification::extend('sms', fn ($app): SmsChannel => $app->make(SmsChannel::class));
    }
}
