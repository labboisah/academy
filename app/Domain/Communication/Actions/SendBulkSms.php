<?php

namespace App\Domain\Communication\Actions;

use App\Domain\Communication\SmsMessage;
use App\Domain\Communication\SmsPhoneNumber;
use App\Jobs\Communication\DeliverSms;
use InvalidArgumentException;

class SendBulkSms
{
    /**
     * @param  list<string>  $phoneNumbers
     */
    public function execute(array $phoneNumbers, string $message, ?string $gateway = null): int
    {
        $smsMessage = new SmsMessage(
            $message,
            $gateway ?? (string) config('services.bulksms_nigeria.gateway', 'direct-refund'),
        );
        $recipients = [];

        foreach ($phoneNumbers as $phoneNumber) {
            if (! is_string($phoneNumber)) {
                throw new InvalidArgumentException('Bulk SMS recipients must be phone number strings.');
            }

            $recipients[] = SmsPhoneNumber::normalize($phoneNumber);
        }

        $recipients = array_values(array_unique($recipients));
        if ($recipients === []) {
            throw new InvalidArgumentException('At least one SMS recipient is required.');
        }

        foreach ($recipients as $recipient) {
            DeliverSms::dispatch($recipient, $smsMessage->body, $smsMessage->gateway)
                ->onQueue('sms')
                ->afterCommit();
        }

        return count($recipients);
    }
}
