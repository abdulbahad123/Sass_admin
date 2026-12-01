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

    'cpanel' => [
        'host' => env('CPANEL_HOST'),
        'port' => (int) env('CPANEL_PORT', 2083),
        'user' => env('CPANEL_USER'),
        'password' => env('CPANEL_PASSWORD'),
        'api_token' => env('CPANEL_API_TOKEN'),
        'use_ssl' => filter_var(env('CPANEL_USE_SSL', true), FILTER_VALIDATE_BOOLEAN),
        'verify_ssl' => filter_var(env('CPANEL_VERIFY_SSL', false), FILTER_VALIDATE_BOOLEAN),
        'db_user' => env('CPANEL_DB_USER'),
        'grant_users' => array_values(array_filter(array_map('trim', explode(',', (string) env('CPANEL_GRANT_USERS', ''))))),
        'admin_db_user' => env('DB_USERNAME_admin'),
        'admin_db_password' => env('DB_PASSWORD_admin'),
        'launchshop_main_db' => env('LAUNCHSHOP_MAIN_DB', env('LAUNCHSHOP_DB')),
        'launchshop_main_db_user' => env('LAUNCHSHOP_MAIN_DB_USER'),
        'launchshop_main_db_pass' => env('LAUNCHSHOP_MAIN_DB_PASS'),
        'whatsapp_db' => env('WHATSAPP_DB'),
        'main_admin_host' => env('MAIN_ADMIN_HOST'),
        'mysql_binary' => env('MYSQL_BINARY'),
    ],

];
