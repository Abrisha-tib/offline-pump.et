<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daily Payment Quota (Per User)
    |--------------------------------------------------------------------------
    |
    | Maximum number of payments a single user may create in a 24-hour
    | rolling window. This quota is tied to user_id (identity), not IP or session,
    | preventing bypass via IP rotation or multiple sessions.
    |
    | This addresses Business Logic Abuse where authorized users perform
    | mass submission of fake payments.
    |
    */
    'daily_payment_quota' => (int) env('PAYMENT_DAILY_QUOTA', 50),

    /*
    |--------------------------------------------------------------------------
    | Daily Payment Quota (Per Tenant/Biller)
    |--------------------------------------------------------------------------
    |
    | Maximum number of payments a single tenant (biller) may create in a
    | 24-hour rolling window. This provides a secondary quota to prevent attacks
    | distributed across multiple compromised accounts within the same tenant.
    |
    | Set to 0 to disable tenant-level quotas.
    |
    */
    'daily_payment_quota_tenant' => (int) env('PAYMENT_DAILY_QUOTA_TENANT', 500),

    /*
    |--------------------------------------------------------------------------
    | Payment Adjustment Approval Threshold
    |--------------------------------------------------------------------------
    |
    | If a payment adjustment (update) exceeds this threshold (in currency units),
    | it requires admin approval before being saved. This prevents unauthorized
    | manipulation of payment amounts.
    |
    */
    'adjustment_approval_threshold' => (float) env('PAYMENT_ADJUSTMENT_APPROVAL_THRESHOLD', 1000),

];
