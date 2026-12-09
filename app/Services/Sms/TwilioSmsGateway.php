<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwilioSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): bool
    {
        $cfg = config('sms.drivers.twilio', []);
        $sid = (string) ($cfg['account_sid'] ?? '');
        $token = (string) ($cfg['auth_token'] ?? '');
        $from = (string) ($cfg['from'] ?? '');

        if ($sid === '' || $token === '' || $from === '') {
            Log::warning('[TLS SMS] Twilio credentials incomplete; skipping send.');

            return false;
        }

        $response = Http::timeout(10)
            ->withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => $from,
                'To' => $to,
                'Body' => $message,
            ]);

        return $response->successful();
    }
}
