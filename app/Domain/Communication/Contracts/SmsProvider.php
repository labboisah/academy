<?php

namespace App\Domain\Communication\Contracts;

interface SmsProvider
{
    public function send(string $phoneNumber, string $message): void;
}
