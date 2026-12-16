<?php

namespace App\Domain\Communication\Exceptions;

use RuntimeException;

class SmsProviderException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $httpStatus,
        public readonly ?string $providerCode,
    ) {
        parent::__construct($message);
    }
}
