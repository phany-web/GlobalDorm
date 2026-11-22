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

    /*
    |--------------------------------------------------------------------------
    | Google OAuth 2.0 ("Continue with Google")
    |--------------------------------------------------------------------------
    |
    | Create an OAuth 2.0 Client ID (type: Web application) in Google Cloud
    | Console -> APIs & Services -> Credentials, then paste the values here.
    |
    | Authorised redirect URI to register in the console:
    |     {APP_URL}/api/auth/google/callback      e.g. http://localhost:8000/api/auth/google/callback
    |
    */

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),

        // Leave empty to auto-use {APP_URL}/api/auth/google/callback
        'redirect' => env('GOOGLE_REDIRECT_URI'),

        // Where the browser is sent back to after Google returns (the Vue SPA)
        'frontend_url' => env('GOOGLE_FRONTEND_URL', env('APP_URL')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Bakong Open API (National Bank of Cambodia) - KHQR payments
    |--------------------------------------------------------------------------
    |
    | Students pay their bill by scanning a KHQR code built from the account
    | below. The token comes from https://api-bakong.nbc.gov.kh (valid 90 days)
    | and is only ever read from the environment - never commit it.
    |
    | api_url:      https://api-bakong.nbc.gov.kh (live)
    |                https://sit-api-bakong.nbc.gov.kh (sandbox)
    | account_id:   the Bakong account, e.g. phany_nang@bkrt
    | account_name: printed on the QR (tag 59), max 25 characters
    |
    */

    'bakong' => [
        'api_url' => env('BAKONG_API_URL', 'https://api-bakong.nbc.gov.kh'),
        'token' => env('BAKONG_TOKEN'),

        // Several tokens, comma separated, tried in order. Each one has its
        // own daily request limit: when Bakong says a token's limit is used
        // up (or refuses it as unauthorized) the next one takes over, and the
        // spent one is skipped for `key_cooldown_minutes` before it is tried
        // again. BAKONG_TOKEN on its own still works for a single key.
        'tokens' => array_values(array_filter(array_map(
            'trim',
            preg_split('/[\s,]+/', (string) env('BAKONG_TOKENS', '')) ?: [],
        ))),
        'key_cooldown_minutes' => (int) env('BAKONG_KEY_COOLDOWN_MINUTES', 60),

        // Check outstanding KHQR codes after web requests (once a minute at
        // most), so paid codes are booked even without a scheduler.
        'reconcile_after_requests' => filter_var(env('BAKONG_RECONCILE_AFTER_REQUESTS', true), FILTER_VALIDATE_BOOLEAN),

        'account_id' => env('BAKONG_ACCOUNT_ID'),
        'account_name' => env('BAKONG_ACCOUNT_NAME', env('APP_NAME', 'GSCDorm')),
        'city' => env('BAKONG_MERCHANT_CITY', 'Phnom Penh'),
        'expire_minutes' => (int) env('BAKONG_QR_EXPIRE_MINUTES', 15),

        // Some Windows PHP builds (WAMP/XAMPP) ship without a CA store, which
        // makes every https call fail with "unable to get local issuer
        // certificate". Point this at a cacert.pem to keep TLS verification on.
        'ca_bundle' => env('BAKONG_CA_BUNDLE', storage_path('app/cacert.pem')),
        'verify_ssl' => filter_var(env('BAKONG_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),
    ],

];
