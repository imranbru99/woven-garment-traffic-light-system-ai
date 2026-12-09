<?php

return [
    'timezone' => env('APP_TIMEZONE', 'Asia/Dhaka'),

    'supported_locales' => ['en', 'bn'],

    'defaults' => [
        'sample_size' => 7,
        'yellow_min_defective' => 1,
        'red_min_defective' => 2,
        'critical_defect_triggers_red' => true,
        'required_rounds_per_day' => 4,
        'green_recheck_minutes' => 120,
        'yellow_recheck_minutes' => 45,
        'red_recheck_minutes' => 20,
        'repeated_red_threshold' => 2,
        'repeated_red_window_hours' => 24,
        'escalation_l1_minutes' => 15,
        'escalation_l2_minutes' => 30,
        'require_capa_before_red_release' => true,
    ],

    'offline_sync' => [
        'max_batch_size' => 200,
        'max_photo_kb' => 5120,
        'allowed_photo_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    'photos' => [
        'disk' => env('TLS_PHOTO_DISK', 'local'),
        'directory' => 'tls-inspection-photos',
    ],
];
