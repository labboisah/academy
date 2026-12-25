<?php

return [
    'base_url' => rtrim((string) env('ALIGNEX_BASE_URL', 'http://localhost:8001'), '/'),
    'integration_secret' => env('ALIGNEX_INTEGRATION_SECRET', ''),
    'organization_id' => env('ALIGNEX_ORGANIZATION_ID'),
    'timeout_seconds' => (int) env('ALIGNEX_TIMEOUT_SECONDS', 10),
    'admin' => [
        'enabled' => (bool) env('ALIGNEX_ADMIN_ENABLED', true),
        'prefix' => 'alignex',
        'middleware' => ['web', 'auth'],
    ],
];
