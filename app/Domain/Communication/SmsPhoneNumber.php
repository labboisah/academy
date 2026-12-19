<?php

namespace App\Domain\Communication;

use App\Models\User;
use InvalidArgumentException;

final class SmsPhoneNumber
{
    public static function normalize(string $phoneNumber): string
    {
        $phoneNumber = trim($phoneNumber);
        if ($phoneNumber === '' || ! preg_match('/^[+()\s.\-0-9]+$/', $phoneNumber)) {
            throw new InvalidArgumentException('SMS recipient must be a valid international phone number.');
        }

        $digits = preg_replace('/\D+/', '', $phoneNumber) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '234'.substr($digits, 1);
        }

        if (! preg_match('/^[1-9]\d{6,14}$/', $digits)) {
            throw new InvalidArgumentException('SMS recipient must be a valid international phone number.');
        }

        return $digits;
    }

    public static function forUser(User $user): ?string
    {
        $phoneNumbers = [
            $user->userProfile?->phone,
            $user->phone,
            $user->applicantProfile?->phone,
        ];

        foreach ($phoneNumbers as $phoneNumber) {
            if (! is_string($phoneNumber) || trim($phoneNumber) === '') {
                continue;
            }

            try {
                return self::normalize($phoneNumber);
            } catch (InvalidArgumentException) {
                continue;
            }
        }

        return null;
    }
}
