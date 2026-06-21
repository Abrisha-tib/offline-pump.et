<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daily Bill Quota (Per User)
    |--------------------------------------------------------------------------
    |
    | Maximum number of bills a single user may create/void in a 24-hour
    | rolling window. This quota is tied to user_id (identity), not IP or session,
    | preventing bypass via IP rotation or multiple sessions.
    |
    | This addresses Business Logic Abuse where authorized users perform
    | mass bill manipulation.
    |
    */
    'daily_bill_quota' => (int) env('BILL_DAILY_QUOTA', 30),

    /*
    |--------------------------------------------------------------------------
    | Daily Bill Quota (Per Tenant/Biller)
    |--------------------------------------------------------------------------
    |
    | Maximum number of bills a single tenant (biller) may create/void in a
    | 24-hour rolling window. This provides a secondary quota to prevent attacks
    | distributed across multiple compromised accounts within the same tenant.
    |
    | Set to 0 to disable tenant-level quotas.
    |
    */
    'daily_bill_quota_tenant' => (int) env('BILL_DAILY_QUOTA_TENANT', 300),

    /*
    |--------------------------------------------------------------------------
    | Manual Bill Creation Approval Threshold
    |--------------------------------------------------------------------------
    |
    | If a manually created bill exceeds this threshold (in currency units),
    | it requires admin approval before being saved. This prevents unauthorized
    | manipulation of bill amounts.
    |
    | Set to 0 to disable approval workflow for manual bill creation.
    |
    */
    'manual_creation_approval_threshold' => (float) env('BILL_MANUAL_CREATION_APPROVAL_THRESHOLD', 5000),

    /*
    |--------------------------------------------------------------------------
    | Bill Voiding Approval Threshold
    |--------------------------------------------------------------------------
    |
    | If a bill to be voided exceeds this threshold (in currency units),
    | it requires admin approval before being voided. This prevents unauthorized
    | voiding of large bills.
    |
    | Set to 0 to disable approval workflow for bill voiding.
    |
    */
    'voiding_approval_threshold' => (float) env('BILL_VOIDING_APPROVAL_THRESHOLD', 1000),

];
