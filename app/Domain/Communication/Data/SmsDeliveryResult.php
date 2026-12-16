<?php

namespace App\Domain\Communication\Data;

final readonly class SmsDeliveryResult
{
    public function __construct(
        public string $status,
        public ?string $providerMessageId = null,
        public ?string $gateway = null,
    ) {}

    public static function accepted(string $providerMessageId, string $gateway): self
    {
        return new self('accepted', $providerMessageId, $gateway);
    }

    public static function simulated(string $gateway): self
    {
        return new self('simulated', null, $gateway);
    }
}
