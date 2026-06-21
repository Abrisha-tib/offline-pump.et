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

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'telebirr' => [
        'app_id' => env('TELEBIRR_APP_ID'),
        'app_key' => env('TELEBIRR_APP_KEY'),
        'app_secret' => env('TELEBIRR_APP_SECRET'),
        'merchant_code' => env('TELEBIRR_MERCHANT_CODE'),
        'strict_merchant' => (bool) env('TELEBIRR_STRICT_MERCHANT', false),
        'private_key' => env('TELEBIRR_PRIVATE_KEY'),
        'public_key' => env('TELEBIRR_PUBLIC_KEY'),
        'callback_url' => env('TELEBIRR_NOTIFY_URL'),
        'base_url' => env('TELEBIRR_BASE_URL', 'https://developerportal.ethiotelebirr.et:38443/apiaccess/payment/gateway'),
        'allow_ips' => explode(',', env('TELEBIRR_ALLOW_IPS', '')), // optional allowlist
    ],

    'sms' => [
        'default' => env('SMS_GATEWAY', 'log'), // log, ethio_telecom, hiwot
        'ethio_telecom' => [
            'api_url' => env('ETHIO_TELECOM_SMS_URL'),
            'api_key' => env('ETHIO_TELECOM_API_KEY'),
            'sender_id' => env('ETHIO_TELECOM_SENDER_ID', 'WATERPAY'),
        ],
        'hiwot' => [
            'api_url' => env('HIWOT_SMS_URL'),
            'api_key' => env('HIWOT_API_KEY'),
            'sender_id' => env('HIWOT_SENDER_ID', 'WATERPAY'),
        ],
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'notifications_chat_id' => env('TELEGRAM_CHAT_ID'),
    ],

    'tesseract' => [
        'path'      => env('TESSERACT_PATH', 'tesseract'),
        'data_path' => env('TESSERACT_DATA_PATH'),
    ],

    'easyocr' => [
        // FastAPI OCR microservice URL (ocr_server.py running via uvicorn).
        // When set, the model stays loaded in RAM and each request takes ~0.3–0.5 s.
        // Leave empty to skip FastAPI and fall through to the subprocess or Tesseract.
        // Example: 'http://127.0.0.1:8100'
        'server_url'  => env('EASYOCR_SERVER_URL'),
        // Path to the Python 3 executable. Override via EASYOCR_PYTHON_PATH in .env.
        // Examples: 'python3', '/usr/bin/python3', 'C:/Python311/python.exe'
        'python_path' => env('EASYOCR_PYTHON_PATH', 'python3'),
        // Absolute path to ocr.py. Defaults to <base_path>/scripts/ocr.py.
        'script_path' => env('EASYOCR_SCRIPT_PATH', base_path('scripts/ocr.py')),
        // Set to false to disable EasyOCR subprocess and always use Tesseract.
        'enabled'     => env('EASYOCR_ENABLED', true),
    ],

];
