<?php

declare(strict_types=1);

return [
    'base_url' => env('RUBIKA_WS_URL', 'http://localhost:3000'),
    'api_key' => env('RUBIKA_WS_API_KEY', 'change-me'),

    'timeout' => (int) env('RUBIKA_WS_TIMEOUT', 60),
    'connect_timeout' => (int) env('RUBIKA_WS_CONNECT_TIMEOUT', 10),
    'retry_times' => (int) env('RUBIKA_WS_RETRY_TIMES', 0),
    'retry_sleep_ms' => (int) env('RUBIKA_WS_RETRY_SLEEP_MS', 500),

    'allowed_image_extensions' => [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
    ],

    'webhook' => [
        'enabled' => (bool) env('RUBIKA_WS_WEBHOOK_ENABLED', true),
        'path' => env('RUBIKA_WS_WEBHOOK_PATH', 'api/rubika/webhook'),
        'middleware' => ['api'],
        'secret' => env('RUBIKA_WS_WEBHOOK_SECRET'),
    ],
];
