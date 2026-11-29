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
    
    'looker' => [
        'token' => env('LOOKER_API_TOKEN'),
    ],


    'github' => [
        'repo' => env('GITHUB_REPO', 'hzzq-dev/flx-streaming'),
        'token' => env('GITHUB_TOKEN'),
        'branch' => env('GITHUB_BRANCH', 'main'),
        'author_name' => env('GITHUB_AUTHOR_NAME', 'Gustavo Visentini'),
        'author_email' => env('GITHUB_AUTHOR_EMAIL', 'fluxo@hzzq.com.br'),
    ],

];
