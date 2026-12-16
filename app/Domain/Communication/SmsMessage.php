<?php

namespace App\Domain\Communication;

use InvalidArgumentException;

final readonly class SmsMessage
{
    private const array GATEWAYS = [
        'direct-refund',
        'international',
        'corporate',
        'direct-corporate',
        'otp',
    ];

    public function __construct(
        public string $body,
        public string $gateway,
    ) {
        if (trim($body) === '') {
            throw new InvalidArgumentException('SMS text cannot be empty.');
        }

        if (! in_array($gateway, self::GATEWAYS, true)) {
            throw new InvalidArgumentException('The BulkSMS Nigeria gateway is not supported.');
        }
    }
}
