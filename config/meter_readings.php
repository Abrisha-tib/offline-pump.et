<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Meter Reading Anomaly Detection Threshold
    |--------------------------------------------------------------------------
    |
    | If a meter reading differs from the previous one by more than this
    | percentage threshold, it will be flagged for admin approval instead of
    | being automatically saved to the database. This prevents meter spoofing
    | attacks where users submit false readings to inflate or deflate bills.
    |
    */
    'anomaly_threshold_percent' => (float) env('METER_READING_ANOMALY_THRESHOLD', 20),

    /*
    |--------------------------------------------------------------------------
    | Daily Meter Reading Quota (Per User)
    |--------------------------------------------------------------------------
    |
    | Maximum number of meter readings a single user may submit in a 24-hour
    | rolling window. This quota is tied to user_id (identity), not IP or session,
    | preventing bypass via IP rotation or multiple sessions.
    |
    | This addresses Business Logic Abuse where authorized users perform
    | mass submission of fake readings (meter spoofing).
    |
    */
    'daily_reading_quota' => (int) env('METER_READING_DAILY_QUOTA', 100),

    /*
    |--------------------------------------------------------------------------
    | Daily Meter Reading Quota (Per Tenant/Biller)
    |--------------------------------------------------------------------------
    |
    | Maximum number of meter readings a single tenant (biller) may submit in a
    | 24-hour rolling window. This provides a secondary quota to prevent attacks
    | distributed across multiple compromised accounts within the same tenant.
    |
    | Set to 0 to disable tenant-level quotas.
    |
    */
    'daily_reading_quota_tenant' => (int) env('METER_READING_DAILY_QUOTA_TENANT', 1000),

];
