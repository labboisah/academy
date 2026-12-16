<?php

namespace App\Jobs\Communication;

use App\Domain\Communication\Actions\SendSms;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeliverSms implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(
        public readonly string $phoneNumber,
        public readonly string $message,
        public readonly string $gateway,
    ) {}

    public function handle(SendSms $sendSms): void
    {
        $sendSms->execute($this->phoneNumber, $this->message, $this->gateway);
    }
}
