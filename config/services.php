<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'paystack' => [
        'secret' => env('PAYSTACK_SECRET_KEY'),
    ],

    'flutterwave' => [
        'checkout_mode' => env('FLUTTERWAVE_CHECKOUT_MODE', 'v3'),
        'secret' => env('FLUTTERWAVE_SECRET_KEY'),
        'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
        'client_id' => env('FLUTTERWAVE_CLIENT_ID'),
        'client_secret' => env('FLUTTERWAVE_CLIENT_SECRET'),
        'encryption_key' => env('FLUTTERWAVE_ENCRYPTION_KEY'),
        'token_url' => env(
            'FLUTTERWAVE_TOKEN_URL',
            'https://idp.flutterwave.com/realms/flutterwave/protocol/openid-connect/token',
        ),
        'api_base_url' => env(
            'FLUTTERWAVE_API_BASE_URL',
            'https://developersandbox-api.flutterwave.com',
        ),
        'webhook_secret' => env('FLUTTERWAVE_WEBHOOK_SECRET'),
    ],

    'bulksms_nigeria' => [
        'api_token' => env('BULKSMS_NIGERIA_API_TOKEN'),
        'sender_id' => env('BULKSMS_NIGERIA_SENDER_ID'),
        'base_url' => env('BULKSMS_NIGERIA_BASE_URL', 'https://www.bulksmsnigeria.com/api/v2'),
        'gateway' => env('BULKSMS_NIGERIA_GATEWAY', 'direct-refund'),
        'dry_run' => env('BULKSMS_NIGERIA_DRY_RUN', false),
    ],

];
