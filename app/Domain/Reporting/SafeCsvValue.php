<?php

namespace App\Domain\Reporting;

class SafeCsvValue
{
    public static function sanitize(string|int|float|null $value): string
    {
        $value = (string) $value;

        return preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value)
            ? "'".$value
            : $value;
    }
}
