<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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

    // M-PESA Daraja. Secrets stay in .env — never hard-coded.
    'mpesa' => [
        'env' => env('MPESA_ENV', 'sandbox'),
        'base_url' => env('MPESA_BASE_URL', 'https://sandbox.safaricom.co.ke'),
        'consumer_key' => env('MPESA_CONSUMER_KEY'),
        'consumer_secret' => env('MPESA_CONSUMER_SECRET'),
        'shortcode' => env('MPESA_SHORTCODE'),          // general / STK shortcode (e.g. 174379)
        // C2B uses its own sandbox test shortcode (a 600xxx from Daraja "Test Credentials").
        // Falls back to MPESA_SHORTCODE when unset.
        'c2b_shortcode' => env('MPESA_C2B_SHORTCODE'),
        'passkey' => env('MPESA_PASSKEY'),              // STK push (later phase)

        // Public base for callbacks (e.g. your ngrok HTTPS URL). The C2B paths must
        // NOT contain "mpesa" — Safaricom rejects such URLs — so we use /api/payments/*.
        'callback_base_url' => env('MPESA_CALLBACK_BASE_URL', env('APP_URL')),
        'confirmation_url' => env('MPESA_CONFIRMATION_URL')
            ?: rtrim(env('MPESA_CALLBACK_BASE_URL', env('APP_URL')), '/').'/api/payments/confirmation',
        'validation_url' => env('MPESA_VALIDATION_URL')
            ?: rtrim(env('MPESA_CALLBACK_BASE_URL', env('APP_URL')), '/').'/api/payments/validation',
    ],

];
