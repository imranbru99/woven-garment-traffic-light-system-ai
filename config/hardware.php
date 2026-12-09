<?php

return [
    'enabled' => (bool) env('HARDWARE_LIGHTS_ENABLED', true),

    'driver' => env('HARDWARE_TRANSPORT_DRIVER', 'http'), // http | mqtt

    'heartbeat_timeout_seconds' => (int) env('HARDWARE_HEARTBEAT_TIMEOUT', 180),

    'mqtt' => [
        'host' => env('MQTT_HOST', '127.0.0.1'),
        'port' => (int) env('MQTT_PORT', 1883),
        'username' => env('MQTT_USERNAME'),
        'password' => env('MQTT_PASSWORD'),
        'client_id' => env('MQTT_CLIENT_ID', 'tls-server'),
        'topic_prefix' => env('MQTT_TOPIC_PREFIX', 'tls/lights'),
    ],
];
