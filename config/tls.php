<?php

return [
    /*
    |--------------------------------------------------------------------------
    | TLS/SSL Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for enforcing TLS 1.2+ protocols for web portals and APIs.
    | Note: Actual TLS protocol enforcement is configured at the web server level
    | (nginx/apache). This configuration is for application-level TLS settings.
    |
    */

    'enforce_https' => env('FORCE_HTTPS', true),

    'hsts' => [
        'enabled' => env('HSTS_ENABLED', true),
        'max_age' => env('HSTS_MAX_AGE', 63072000), // 2 years in seconds
        'include_subdomains' => env('HSTS_INCLUDE_SUBDOMAINS', true),
        'preload' => env('HSTS_PRELOAD', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Client TLS Configuration
    |--------------------------------------------------------------------------
    |
    | TLS configuration for outgoing HTTP requests (Guzzle, etc.)
    | This ensures the application only connects to servers using TLS 1.2+
    |
    */
    'http_client' => [
        'verify' => env('TLS_VERIFY_PEER', true),
        'verify_peer_name' => env('TLS_VERIFY_PEER_NAME', true),
        'allow_self_signed' => env('TLS_ALLOW_SELF_SIGNED', false),
        'min_tls_version' => env('TLS_MIN_VERSION', 'TLSv1.2'),
        'max_tls_version' => env('TLS_MAX_VERSION', 'TLSv1.3'),
        'ciphers' => env('TLS_CIPHERS', 'HIGH:!aNULL:!MD5:!3DES'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stream Context TLS Configuration
    |--------------------------------------------------------------------------
    |
    | TLS configuration for PHP stream contexts (file_get_contents, etc.)
    |
    */
    'stream_context' => [
        'verify_peer' => env('TLS_VERIFY_PEER', true),
        'verify_peer_name' => env('TLS_VERIFY_PEER_NAME', true),
        'allow_self_signed' => env('TLS_ALLOW_SELF_SIGNED', false),
        'cafile' => env('TLS_CAFILE'),
        'capath' => env('TLS_CAPATH'),
        'local_cert' => env('TLS_LOCAL_CERT'),
        'local_pk' => env('TLS_LOCAL_PK'),
    ],
];
