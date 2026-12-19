<?php

namespace App\Notifications\Channels;

use App\Domain\Communication\Actions\SendSms;
use Illuminate\Notifications\Notification;

class SmsChannel
{
    public function __construct(private readonly SendSms $sendSms) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $phoneNumber = $notifiable->routeNotificationFor('sms');
        if (! is_string($phoneNumber) || $phoneNumber === '') {
            return;
        }

        $this->sendSms->execute($phoneNumber, $notification->toSms($notifiable));
    }
}
