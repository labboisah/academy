<?php

namespace App\Domain\Communication\Actions;

use App\Domain\Communication\Contracts\SmsProvider;
use App\Domain\Communication\Data\SmsDeliveryResult;

class SendSms
{
    public function __construct(private SmsProvider $smsProvider) {}

    public function execute(string $phoneNumber, string $message, ?string $gateway = null): SmsDeliveryResult
    {
        return $this->smsProvider->send($phoneNumber, $message, $gateway);
    }
}
