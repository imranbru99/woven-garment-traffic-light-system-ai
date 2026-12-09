<?php

return [
    'enabled' => (bool) env('AI_ENABLED', true),

    'driver' => env('AI_DRIVER', 'null'), // openai | gemini | null

    'queue' => env('AI_QUEUE', 'ai'),

    'monthly_budget_usd' => (float) env('AI_MONTHLY_BUDGET_USD', 25.00),

    'min_history' => [
        'inspections' => (int) env('AI_MIN_HISTORY_INSPECTIONS', 15),
        'days' => (int) env('AI_MIN_HISTORY_DAYS', 3),
    ],

    // Optional photo defect suggestion is OFF by default per system rules
    'photo_defect_suggestion_enabled' => (bool) env('AI_PHOTO_SUGGESTION_ENABLED', false),

    'drivers' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'vision_model' => env('OPENAI_VISION_MODEL', 'gpt-4o-mini'),
            'timeout' => (int) env('AI_HTTP_TIMEOUT', 30),
            'input_cost_per_1m' => 0.15,
            'output_cost_per_1m' => 0.60,
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
            'vision_model' => env('GEMINI_VISION_MODEL', 'gemini-2.5-flash'),
            'timeout' => (int) env('AI_HTTP_TIMEOUT', 30),
            'input_cost_per_1m' => 0.15,
            'output_cost_per_1m' => 0.60,
        ],
    ],
];
