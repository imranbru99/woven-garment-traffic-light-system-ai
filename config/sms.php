<?php

return [
    'driver' => env('SMS_DRIVER', 'log'), // log | http | twilio

    'drivers' => [
        'log' => [
            'channel' => env('SMS_LOG_CHANNEL', 'stack'),
        ],
        'http' => [
            'url' => env('SMS_HTTP_URL', ''),
            'method' => env('SMS_HTTP_METHOD', 'POST'),
            'api_key' => env('SMS_HTTP_API_KEY', ''),
            'sender_id' => env('SMS_HTTP_SENDER_ID', 'TLS-QC'),
            'to_param' => env('SMS_HTTP_TO_PARAM', 'to'),
            'message_param' => env('SMS_HTTP_MESSAGE_PARAM', 'message'),
            'api_key_param' => env('SMS_HTTP_API_KEY_PARAM', 'api_key'),
            'sender_param' => env('SMS_HTTP_SENDER_PARAM', 'sender_id'),
        ],
        'twilio' => [
            'account_sid' => env('TWILIO_ACCOUNT_SID', ''),
            'auth_token' => env('TWILIO_AUTH_TOKEN', ''),
            'from' => env('TWILIO_FROM', ''),
        ],
    ],
];
