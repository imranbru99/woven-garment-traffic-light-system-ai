<?php

namespace App\Notifications\Channels;

use App\Contracts\SmsGateway;
use Illuminate\Notifications\Notification;

class SmsChannel
{
    public function __construct(private readonly SmsGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $phone = $notifiable->phone ?? null;
        if (empty($phone)) {
            return;
        }

        $message = (string) $notification->toSms($notifiable);
        if ($message !== '') {
            $this->gateway->send((string) $phone, $message);
        }
    }
}
