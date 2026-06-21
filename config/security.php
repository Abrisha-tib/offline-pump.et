<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IP-Based Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Infrastructure-level rate limiting to prevent resource exhaustion
    | and add defense-in-depth against automated attacks.
    |
    */
    'ip_rate_limit' => [
        'max_requests' => (int) env('IP_RATE_LIMIT_MAX_REQUESTS', 1000),
        'decay_minutes' => (int) env('IP_RATE_LIMIT_DECAY_MINUTES', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Behavioral Anomaly Detection
    |--------------------------------------------------------------------------
    |
    | Thresholds for detecting suspicious behavior patterns.
    |
    */
    'anomaly_detection' => [
        // Maximum number of different accounts performing similar actions from same IP within 1 minute
        'max_accounts_per_ip_per_minute' => (int) env('ANOMALY_MAX_ACCOUNTS_PER_IP', 5),
        
        // Maximum number of actions per minute that triggers anomaly alert
        'max_actions_per_minute' => (int) env('ANOMALY_MAX_ACTIONS_PER_MINUTE', 30),
        
        // Time window in minutes to check for patterns
        'pattern_window_minutes' => (int) env('ANOMALY_PATTERN_WINDOW_MINUTES', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Session Monitoring
    |--------------------------------------------------------------------------
    |
    | Thresholds for detecting unusual session patterns.
    |
    */
    'session_monitoring' => [
        // Maximum number of concurrent sessions per user
        'max_concurrent_sessions' => (int) env('SESSION_MAX_CONCURRENT', 3),
        
        // Session timeout in minutes
        'timeout_minutes' => (int) env('SESSION_TIMEOUT_MINUTES', 60),
        
        // Maximum number of login attempts per IP per hour
        'max_login_attempts_per_ip_per_hour' => (int) env('SESSION_MAX_LOGIN_ATTEMPTS', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | IP Reputation
    |--------------------------------------------------------------------------
    |
    | Settings for IP reputation checking and blocking.
    |
    */
    'ip_reputation' => [
        'enabled' => (bool) env('IP_REPUTATION_ENABLED', false),
        
        // List of trusted IP ranges (CIDR notation)
        'trusted_ips' => array_filter(explode(',', env('IP_REPUTATION_TRUSTED_IPS', ''))),
        
        // List of blocked IP ranges (CIDR notation)
        'blocked_ips' => array_filter(explode(',', env('IP_REPUTATION_BLOCKED_IPS', ''))),
        
        // Block IPs that exceed this many violations
        'max_violations_before_block' => (int) env('IP_REPUTATION_MAX_VIOLATIONS', 10),
        
        // Block duration in hours
        'block_duration_hours' => (int) env('IP_REPUTATION_BLOCK_DURATION_HOURS', 24),
    ],

    /*
    |--------------------------------------------------------------------------
    | IP Ban System
    |--------------------------------------------------------------------------
    |
    | Automatic IP banning for repeated CRITICAL security incidents.
    | When an IP exceeds the threshold of CRITICAL incidents within the time window,
    | it is automatically banned for the specified duration.
    |
    */
    'ip_ban_critical_threshold' => (int) env('IP_BAN_CRITICAL_THRESHOLD', 3),
    'ip_ban_window_minutes' => (int) env('IP_BAN_WINDOW_MINUTES', 60),
    'ip_ban_duration_minutes' => (int) env('IP_BAN_DURATION_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | CAPTCHA After Rate Limit
    |--------------------------------------------------------------------------
    |
    | Require CAPTCHA verification after rate limit violations for high-risk operations.
    | When a user hits a rate limit, they will be required to complete a CAPTCHA
    | challenge before being allowed to proceed with subsequent requests.
    |
    */
    'captcha_after_rate_limit' => (bool) env('CAPTCHA_AFTER_RATE_LIMIT', true),
    'captcha_duration_minutes' => (int) env('CAPTCHA_DURATION_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Device Fingerprinting
    |--------------------------------------------------------------------------
    |
    | Track device fingerprints to detect new devices and suspicious activity.
    | Helps prevent account takeover and unauthorized access from new devices.
    |
    */
    'max_devices_per_user' => (int) env('MAX_DEVICES_PER_USER', 5),
    'device_tracking_enabled' => (bool) env('DEVICE_TRACKING_ENABLED', true),
    'new_device_verification_required' => (bool) env('NEW_DEVICE_VERIFICATION_REQUIRED', false),

    /*
    |--------------------------------------------------------------------------
    | IP Reputation
    |--------------------------------------------------------------------------
    |
    | Check IP addresses against reputation services and track violations.
    | Integrates with AbuseIPDB free tier for global threat intelligence.
    |
    */
    'ip_reputation' => [
        'enabled' => (bool) env('IP_REPUTATION_ENABLED', true),
        'abuseipdb_enabled' => (bool) env('ABUSEIPDB_ENABLED', false),
        'abuseipdb_api_key' => env('ABUSEIPDB_API_KEY'),
        'max_violations_before_block' => (int) env('MAX_VIOLATIONS_BEFORE_BLOCK', 10),
        'block_duration_hours' => (int) env('BLOCK_DURATION_HOURS', 24),
        'blocked_ips' => explode(',', env('BLOCKED_IPS', '')),
        'trusted_ips' => explode(',', env('TRUSTED_IPS', '')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rule-Based Anomaly Detection
    |--------------------------------------------------------------------------
    |
    | Detect anomalies using rule-based logic without ML.
    | Includes velocity checks, geographic anomalies, time-based patterns, etc.
    |
    */
    'rule_based_anomaly_detection_enabled' => (bool) env('RULE_BASED_ANOMALY_DETECTION_ENABLED', true),
    'velocity_threshold' => (int) env('VELOCITY_THRESHOLD', 20), // requests per 10 seconds
    'geographic_anomaly_enabled' => (bool) env('GEOGRAPHIC_ANOMALY_ENABLED', true),
    'time_based_anomaly_enabled' => (bool) env('TIME_BASED_ANOMALY_ENABLED', true),
    'pattern_anomaly_threshold' => (int) env('PATTERN_ANOMALY_THRESHOLD', 10), // identical requests per minute

    /*
    |--------------------------------------------------------------------------
    | Multi-Factor Authentication (MFA)
    |--------------------------------------------------------------------------
    |
    | Configure MFA requirements per role and per user.
    | Priority: user setting > role setting > global setting.
    |
    */
    'mfa_required' => (bool) env('MFA_REQUIRED', false),
    'mfa_enabled_by_default' => (bool) env('MFA_ENABLED_BY_DEFAULT', false),
    'mfa_for_roles' => explode(',', env('MFA_FOR_ROLES', '')), // Comma-separated role names

    /*
    |--------------------------------------------------------------------------
    | Automated Request Timing Detection
    |--------------------------------------------------------------------------
    |
    | Detect automated attacks through request timing analysis.
    | Automated tools typically make requests at consistent, superhuman speeds.
    |
    */
    'automated_timing_min_interval_ms' => (int) env('AUTOMATED_TIMING_MIN_INTERVAL_MS', 500),
    'automated_timing_max_consistent' => (int) env('AUTOMATED_TIMING_MAX_CONSISTENT', 10),
    'automated_timing_window_seconds' => (int) env('AUTOMATED_TIMING_WINDOW_SECONDS', 60),

    /*
    |--------------------------------------------------------------------------
    | Real-Time Security Alerts
    |--------------------------------------------------------------------------
    |
    | Send real-time email alerts for critical security incidents.
    |
    */
    'alerts_enabled' => (bool) env('SECURITY_ALERTS_ENABLED', false),
    'alert_recipients' => array_filter(explode(',', env('SECURITY_ALERT_RECIPIENTS', ''))),

];
