<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Super Admin Bulk Delete Limits
    |--------------------------------------------------------------------------
    |
    | Maximum number of IDs (users/billers) that may be submitted in a single
    | bulk delete request in the super admin panel. Requests exceeding this
    | cap are rejected with HTTP 422.
    |
    */
    'bulk_delete_max_ids' => (int) env('SUPER_BULK_DELETE_MAX_IDS', 10),

    /*
    |--------------------------------------------------------------------------
    | Super Admin Bulk Delete Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Maximum number of bulk delete requests a single super admin may make
    | within the configured window (in minutes). Enforced via route throttle.
    |
    */
    'bulk_delete_rate_limit_attempts' => (int) env('SUPER_BULK_DELETE_RATE_ATTEMPTS', 3),
    'bulk_delete_rate_limit_minutes'  => (int) env('SUPER_BULK_DELETE_RATE_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Super Admin Anomaly Detection Threshold
    |--------------------------------------------------------------------------
    |
    | If a user performs more than this many bulk delete requests within the
    | defined window, the DetectAnomalousSuperBatchDelete middleware will log
    | a CRITICAL security incident and reject the request with HTTP 429.
    |
    */
    'bulk_delete_anomaly_threshold'      => (int) env('SUPER_BULK_DELETE_ANOMALY_THRESHOLD', 5),
    'bulk_delete_anomaly_window_minutes' => (int) env('SUPER_BULK_DELETE_ANOMALY_WINDOW_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Super Admin User Creation Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Maximum number of user creation requests a single super admin may make
    | within the configured window (in minutes). Enforced via route throttle.
    |
    */
    'user_creation_rate_limit_attempts' => (int) env('SUPER_USER_CREATION_RATE_ATTEMPTS', 3),
    'user_creation_rate_limit_minutes'  => (int) env('SUPER_USER_CREATION_RATE_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Super Admin User Creation Anomaly Detection Threshold
    |--------------------------------------------------------------------------
    |
    | If a super admin performs more than this many user creation requests
    | within a rolling window, the DetectAnomalousSuperUserCreation middleware
    | will log a CRITICAL security incident and reject the request with HTTP 429.
    |
    */
    'user_creation_anomaly_threshold'      => (int) env('SUPER_USER_CREATION_ANOMALY_THRESHOLD', 5),
    'user_creation_anomaly_window_minutes' => (int) env('SUPER_USER_CREATION_ANOMALY_WINDOW_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Global User Creation Hard Cap
    |--------------------------------------------------------------------------
    |
    | Maximum number of users that can be created system-wide within the
    | configured time window. This prevents business logic abuse where attackers
    | could create unlimited accounts by staying under per-user rate limits.
    |
    | Set to 0 to disable this limit.
    |
    */
    'global_creation_limit_max_creations'   => (int) env('SUPER_GLOBAL_CREATION_LIMIT_MAX', 50),
    'global_creation_limit_window_minutes' => (int) env('SUPER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES', 60),

];
