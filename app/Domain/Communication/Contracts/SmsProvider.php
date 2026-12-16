<?php

namespace App\Domain\Communication\Contracts;

use App\Domain\Communication\Data\SmsDeliveryResult;

interface SmsProvider
{
    public function send(string $phoneNumber, string $message, ?string $gateway = null): SmsDeliveryResult;
}
