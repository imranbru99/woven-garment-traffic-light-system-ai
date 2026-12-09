<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;

class LogSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): bool
    {
        Log::channel((string) config('sms.drivers.log.channel', 'stack'))
            ->info('[TLS SMS] Outgoing SMS', ['to' => $to, 'message' => $message]);

        return true;
    }
}
