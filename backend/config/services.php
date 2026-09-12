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

];
