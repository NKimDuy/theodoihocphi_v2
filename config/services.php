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
    | API của Trường Đại học Mở TP.HCM (api.ou.edu.vn).
    | Token KHÔNG được viết trong code: khai báo OU_API_TOKEN trong file .env.
    | OU_API_GIA_LAP=true: dùng danh sách đơn vị liên kết giả lập trong
    | storage/app/ou-api/dvlk-gia-lap.json (dùng cho demo / máy không gọi được API).
    */
    'ou_api' => [
        'base_url' => env('OU_API_BASE_URL', 'https://api.ou.edu.vn/api/v1'),
        'token' => env('OU_API_TOKEN'),
        'gia_lap' => (bool) env('OU_API_GIA_LAP', false),
        'verify_ssl' => (bool) env('OU_API_VERIFY_SSL', true),
        'timeout' => (int) env('OU_API_TIMEOUT', 300),
        'cache_phut' => (int) env('OU_API_CACHE_PHUT', 360),
    ],

];
