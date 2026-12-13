<?php

return [
    'name' => env('ACADEMY_NAME', 'KernelBridge Computer Academy'),
    'currency' => env('ACADEMY_CURRENCY', 'NGN'),
    'timezone' => env('APP_TIMEZONE', 'Africa/Lagos'),
    'admin' => [
        'name' => env('ACADEMY_ADMIN_NAME', 'Academy Administrator'),
        'email' => env('ACADEMY_ADMIN_EMAIL'),
        'password' => env('ACADEMY_ADMIN_PASSWORD'),
    ],
];
