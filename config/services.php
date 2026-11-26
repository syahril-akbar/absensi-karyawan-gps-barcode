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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'logbook' => [
        'url' => env('LOGBOOK_URL', 'https://logbook.sidaengpumakassar.com'),
        'internal_url' => env('LOGBOOK_INTERNAL_URL', 'http://127.0.0.1'),
        'sso_secret' => env('LOGBOOK_SSO_SECRET', ''),
        'internal_token' => env('LOGBOOK_INTERNAL_TOKEN', ''),
        'open_time' => env('LOGBOOK_OPEN_TIME', '15:00'),
        'bypass_on_outage' => (bool) env('LOGBOOK_BYPASS_ON_OUTAGE', false),
    ],

];
