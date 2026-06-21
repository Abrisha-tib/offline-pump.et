<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batch Import Limits
    |--------------------------------------------------------------------------
    |
    | Maximum number of customer rows allowed in a single CSV/Excel import.
    | Requests exceeding this limit will be rejected with HTTP 422.
    |
    */
    'import_max_rows' => (int) env('CUSTOMER_IMPORT_MAX_ROWS', 100),

    /*
    |--------------------------------------------------------------------------
    | Import Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Maximum number of import requests a single authenticated user may make
    | within the configured window (in minutes). Enforced via route throttle
    | and the DetectAnomalousBatchImport middleware.
    |
    */
    'import_rate_limit_attempts' => (int) env('CUSTOMER_IMPORT_RATE_ATTEMPTS', 2),
    'import_rate_limit_minutes'  => (int) env('CUSTOMER_IMPORT_RATE_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Import Anomaly Detection Threshold
    |--------------------------------------------------------------------------
    |
    | If a user performs more than this many import requests within a rolling
    | 1-hour window, the DetectAnomalousBatchImport middleware will log a
    | CRITICAL security incident and reject the request with HTTP 429.
    |
    */
    'import_anomaly_threshold' => (int) env('CUSTOMER_IMPORT_ANOMALY_THRESHOLD', 5),
    'import_anomaly_window_minutes' => (int) env('CUSTOMER_IMPORT_ANOMALY_WINDOW_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Individual Customer Creation Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Maximum number of individual customer creation requests a single authenticated
    | user may make within the configured window (in minutes). Enforced via route
    | throttle and the DetectAnomalousCustomerCreation middleware.
    |
    | This prevents bypassing batch import protections by repeatedly calling the
    | individual creation endpoint.
    |
    */
    'creation_rate_limit_attempts' => (int) env('CUSTOMER_CREATION_RATE_ATTEMPTS', 3),
    'creation_rate_limit_minutes'  => (int) env('CUSTOMER_CREATION_RATE_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Customer Creation Anomaly Detection Threshold
    |--------------------------------------------------------------------------
    |
    | If a user performs more than this many individual customer creation requests
    | within a rolling window, the DetectAnomalousCustomerCreation middleware will
    | log a CRITICAL security incident and reject the request with HTTP 429.
    |
    */
    'creation_anomaly_threshold' => (int) env('CUSTOMER_CREATION_ANOMALY_THRESHOLD', 5),
    'creation_anomaly_window_minutes' => (int) env('CUSTOMER_CREATION_ANOMALY_WINDOW_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Individual Customer Deletion Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Maximum number of individual customer deletion requests a single authenticated
    | user may make within the configured window (in minutes). Enforced via route
    | throttle and the DetectAnomalousCustomerDeletion middleware.
    |
    | This prevents bypassing bulk delete protections by repeatedly calling the
    | individual deletion endpoint.
    |
    */
    'deletion_rate_limit_attempts' => (int) env('CUSTOMER_DELETION_RATE_ATTEMPTS', 3),
    'deletion_rate_limit_minutes'  => (int) env('CUSTOMER_DELETION_RATE_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Customer Deletion Anomaly Detection Threshold
    |--------------------------------------------------------------------------
    |
    | If a user performs more than this many individual customer deletion requests
    | within a rolling window, the DetectAnomalousCustomerDeletion middleware will
    | log a CRITICAL security incident and reject the request with HTTP 429.
    |
    */
    'deletion_anomaly_threshold' => (int) env('CUSTOMER_DELETION_ANOMALY_THRESHOLD', 5),
    'deletion_anomaly_window_minutes' => (int) env('CUSTOMER_DELETION_ANOMALY_WINDOW_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Daily Deletion Quota (User-Based Budget)
    |--------------------------------------------------------------------------
    |
    | Maximum number of customers a single user may delete in a 24-hour rolling
    | window. This quota is tied to user_id (identity), not IP or session,
    | preventing bypass via IP rotation or multiple sessions.
    |
    | This addresses Business Logic Abuse where authorized users perform
    | mass data destruction through automation.
    |
    */
    'daily_deletion_quota' => (int) env('CUSTOMER_DAILY_DELETION_QUOTA', 50),

    /*
    |--------------------------------------------------------------------------
    | Bulk Delete Soft Deletion Threshold
    |--------------------------------------------------------------------------
    |
    | If a bulk delete request exceeds this threshold, records are moved to
    | a pending_deletion state instead of being permanently deleted.
    | This requires admin approval before final deletion.
    |
    */
    'bulk_delete_soft_threshold' => (int) env('CUSTOMER_BULK_DELETE_SOFT_THRESHOLD', 10),

    /*
    |--------------------------------------------------------------------------
    | Bulk Delete Limits
    |--------------------------------------------------------------------------
    |
    | Maximum number of customer IDs that may be submitted in a single bulk
    | delete request. Requests exceeding this cap are rejected with HTTP 422.
    | Anomaly detection threshold controls how many bulk-delete requests a
    | single user may make within a rolling 1-hour window before triggering
    | a CRITICAL security incident log.
    |
    | NOTE: These values MUST be set in .env. No defaults are provided for security.
    |
    */
    'bulk_delete_max_ids'             => (int) env('CUSTOMER_BULK_DELETE_MAX_IDS'),
    'bulk_delete_rate_limit_attempts' => (int) env('CUSTOMER_BULK_DELETE_RATE_ATTEMPTS'),
    'bulk_delete_rate_limit_minutes'  => (int) env('CUSTOMER_BULK_DELETE_RATE_MINUTES'),
    'bulk_delete_anomaly_threshold'   => (int) env('CUSTOMER_BULK_DELETE_ANOMALY_THRESHOLD'),
    'bulk_delete_anomaly_window_minutes' => (int) env('CUSTOMER_BULK_DELETE_ANOMALY_WINDOW_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Global Customer Creation Hard Cap
    |--------------------------------------------------------------------------
    |
    | Maximum number of customers that can be created system-wide within the
    | configured time window. This prevents business logic abuse where attackers
    | could create unlimited customers by staying under per-user rate limits.
    |
    | Set to 0 to disable this limit.
    |
    */
    'global_creation_limit_max_creations'   => (int) env('CUSTOMER_GLOBAL_CREATION_LIMIT_MAX', 100),
    'global_creation_limit_window_minutes' => (int) env('CUSTOMER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES', 60),

];
