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
    'encuestas' => [
        'url' => env('MENSAJERIA_API_URL', 'https://hrc-mensajeria.sanluis.gob.ar:8081'),
        'ca_bundle' => env('MENSAJERIA_CA_BUNDLE'),
    ],
    'hospital_api' => [
    'url' => env('HOSPITAL_API_URL'),
    'token' => env('HOSPITAL_API_TOKEN'),
     'timeout' => env('HOSPITAL_API_TIMEOUT', 60),
    'mensajeria' => [
        'url' => env('MENSAJERIA_API_URL'),
    ],
    'segmentacion_personal' => [
    'url' => env('MENSAJERIA_API_URL'),
],
],

];
