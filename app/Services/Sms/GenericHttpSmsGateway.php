<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GenericHttpSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): bool
    {
        $cfg = config('sms.drivers.http', []);
        $url = (string) ($cfg['url'] ?? '');

        if ($url === '') {
            Log::warning('[TLS SMS] HTTP SMS URL not configured; skipping send.');

            return false;
        }

        $payload = [
            $cfg['api_key_param'] ?? 'api_key' => $cfg['api_key'] ?? '',
            $cfg['sender_param'] ?? 'sender_id' => $cfg['sender_id'] ?? 'TLS-QC',
            $cfg['to_param'] ?? 'to' => $to,
            $cfg['message_param'] ?? 'message' => $message,
        ];

        $method = strtoupper((string) ($cfg['method'] ?? 'POST'));
        $response = $method === 'GET'
            ? Http::timeout(10)->get($url, $payload)
            : Http::timeout(10)->post($url, $payload);

        return $response->successful();
    }
}
