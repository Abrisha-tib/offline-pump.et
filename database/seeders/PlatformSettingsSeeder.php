<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * Platform Settings Seeder
 *
 * Seeds the settings table with platform defaults from current .env values.
 * This provides a smooth migration path from .env-based configuration
 * to the database-backed hierarchical settings system.
 */
class PlatformSettingsSeeder extends Seeder
{
    /**
     * Platform default settings with their .env keys and descriptions.
     * Hard caps are marked as such - these represent maximum safe limits
     * that tenants cannot exceed.
     */
    protected array $platformDefaults = [
        // Payments
        'PAYMENT_DAILY_QUOTA' => [
            'env_key' => 'PAYMENT_DAILY_QUOTA',
            'default' => 50,
            'description' => 'Maximum number of payments a single user may create in a 24-hour rolling window',
            'is_hard_cap' => false,
        ],
        'PAYMENT_DAILY_QUOTA_TENANT' => [
            'env_key' => 'PAYMENT_DAILY_QUOTA_TENANT',
            'default' => 500,
            'description' => 'Maximum number of payments a single tenant may create in a 24-hour rolling window',
            'is_hard_cap' => true,
        ],
        'PAYMENT_ADJUSTMENT_APPROVAL_THRESHOLD' => [
            'env_key' => 'PAYMENT_ADJUSTMENT_APPROVAL_THRESHOLD',
            'default' => 1000,
            'description' => 'Payment adjustment amount requiring admin approval',
            'is_hard_cap' => false,
        ],

        // Bills
        'BILL_DAILY_QUOTA' => [
            'env_key' => 'BILL_DAILY_QUOTA',
            'default' => 30,
            'description' => 'Maximum number of bills a single user may create/void in a 24-hour rolling window',
            'is_hard_cap' => false,
        ],
        'BILL_DAILY_QUOTA_TENANT' => [
            'env_key' => 'BILL_DAILY_QUOTA_TENANT',
            'default' => 300,
            'description' => 'Maximum number of bills a single tenant may create/void in a 24-hour rolling window',
            'is_hard_cap' => true,
        ],
        'BILL_MANUAL_CREATION_APPROVAL_THRESHOLD' => [
            'env_key' => 'BILL_MANUAL_CREATION_APPROVAL_THRESHOLD',
            'default' => 5000,
            'description' => 'Manual bill creation amount requiring admin approval',
            'is_hard_cap' => true,
        ],
        'BILL_VOIDING_APPROVAL_THRESHOLD' => [
            'env_key' => 'BILL_VOIDING_APPROVAL_THRESHOLD',
            'default' => 1000,
            'description' => 'Bill voiding amount requiring admin approval',
            'is_hard_cap' => false,
        ],

        // Meter Readings
        'METER_READING_ANOMALY_THRESHOLD' => [
            'env_key' => 'METER_READING_ANOMALY_THRESHOLD',
            'default' => 20,
            'description' => 'Meter reading anomaly detection threshold (percentage)',
            'is_hard_cap' => false,
        ],
        'METER_READING_DAILY_QUOTA' => [
            'env_key' => 'METER_READING_DAILY_QUOTA',
            'default' => 100,
            'description' => 'Maximum number of meter readings a single user may submit in a 24-hour rolling window',
            'is_hard_cap' => false,
        ],
        'METER_READING_DAILY_QUOTA_TENANT' => [
            'env_key' => 'METER_READING_DAILY_QUOTA_TENANT',
            'default' => 1000,
            'description' => 'Maximum number of meter readings a single tenant may submit in a 24-hour rolling window',
            'is_hard_cap' => true,
        ],

        // Customers - Batch Import
        'CUSTOMER_IMPORT_MAX_ROWS' => [
            'env_key' => 'CUSTOMER_IMPORT_MAX_ROWS',
            'default' => 50,
            'description' => 'Maximum number of customer rows allowed in a single CSV/Excel import',
            'is_hard_cap' => true,
        ],
        'CUSTOMER_IMPORT_RATE_ATTEMPTS' => [
            'env_key' => 'CUSTOMER_IMPORT_RATE_ATTEMPTS',
            'default' => 2,
            'description' => 'Maximum import requests per user within rate limit window',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_IMPORT_RATE_MINUTES' => [
            'env_key' => 'CUSTOMER_IMPORT_RATE_MINUTES',
            'default' => 1,
            'description' => 'Rate limit window for import requests (minutes)',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_IMPORT_ANOMALY_THRESHOLD' => [
            'env_key' => 'CUSTOMER_IMPORT_ANOMALY_THRESHOLD',
            'default' => 5,
            'description' => 'Import requests triggering anomaly detection within window',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_IMPORT_ANOMALY_WINDOW_MINUTES' => [
            'env_key' => 'CUSTOMER_IMPORT_ANOMALY_WINDOW_MINUTES',
            'default' => 60,
            'description' => 'Anomaly detection window for import requests (minutes)',
            'is_hard_cap' => false,
        ],

        // Customers - Individual Creation
        'CUSTOMER_CREATION_RATE_ATTEMPTS' => [
            'env_key' => 'CUSTOMER_CREATION_RATE_ATTEMPTS',
            'default' => 5,
            'description' => 'Maximum customer creation requests per user within rate limit window',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_CREATION_RATE_MINUTES' => [
            'env_key' => 'CUSTOMER_CREATION_RATE_MINUTES',
            'default' => 1,
            'description' => 'Rate limit window for customer creation (minutes)',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_CREATION_ANOMALY_THRESHOLD' => [
            'env_key' => 'CUSTOMER_CREATION_ANOMALY_THRESHOLD',
            'default' => 5,
            'description' => 'Customer creation requests triggering anomaly detection',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_CREATION_ANOMALY_WINDOW_MINUTES' => [
            'env_key' => 'CUSTOMER_CREATION_ANOMALY_WINDOW_MINUTES',
            'default' => 60,
            'description' => 'Anomaly detection window for customer creation (minutes)',
            'is_hard_cap' => false,
        ],

        // Customers - Individual Deletion
        'CUSTOMER_DELETION_RATE_ATTEMPTS' => [
            'env_key' => 'CUSTOMER_DELETION_RATE_ATTEMPTS',
            'default' => 3,
            'description' => 'Maximum customer deletion requests per user within rate limit window',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_DELETION_RATE_MINUTES' => [
            'env_key' => 'CUSTOMER_DELETION_RATE_MINUTES',
            'default' => 10,
            'description' => 'Rate limit window for customer deletion (minutes)',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_DELETION_ANOMALY_THRESHOLD' => [
            'env_key' => 'CUSTOMER_DELETION_ANOMALY_THRESHOLD',
            'default' => 5,
            'description' => 'Customer deletion requests triggering anomaly detection',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_DELETION_ANOMALY_WINDOW_MINUTES' => [
            'env_key' => 'CUSTOMER_DELETION_ANOMALY_WINDOW_MINUTES',
            'default' => 60,
            'description' => 'Anomaly detection window for customer deletion (minutes)',
            'is_hard_cap' => false,
        ],

        // Customers - Daily Deletion Quota
        'CUSTOMERS_DAILY_DELETION_QUOTA' => [
            'env_key' => 'CUSTOMERS_DAILY_DELETION_QUOTA',
            'default' => 50,
            'description' => 'Maximum customers a single user may delete in a 24-hour rolling window',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_BULK_DELETE_SOFT_THRESHOLD' => [
            'env_key' => 'CUSTOMER_BULK_DELETE_SOFT_THRESHOLD',
            'default' => 10,
            'description' => 'Bulk delete count triggering soft deletion (requires approval)',
            'is_hard_cap' => false,
        ],

        // Customers - Bulk Delete
        'CUSTOMER_BULK_DELETE_MAX_IDS' => [
            'env_key' => 'CUSTOMER_BULK_DELETE_MAX_IDS',
            'default' => 3,
            'description' => 'Maximum customer IDs allowed in a single bulk delete request',
            'is_hard_cap' => true,
        ],
        'CUSTOMER_BULK_DELETE_RATE_ATTEMPTS' => [
            'env_key' => 'CUSTOMER_BULK_DELETE_RATE_ATTEMPTS',
            'default' => 15,
            'description' => 'Maximum bulk delete requests per user within rate limit window',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_BULK_DELETE_RATE_MINUTES' => [
            'env_key' => 'CUSTOMER_BULK_DELETE_RATE_MINUTES',
            'default' => 1,
            'description' => 'Rate limit window for bulk delete requests (minutes)',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_BULK_DELETE_ANOMALY_THRESHOLD' => [
            'env_key' => 'CUSTOMER_BULK_DELETE_ANOMALY_THRESHOLD',
            'default' => 3,
            'description' => 'Bulk delete requests triggering anomaly detection',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_BULK_DELETE_ANOMALY_WINDOW_MINUTES' => [
            'env_key' => 'CUSTOMER_BULK_DELETE_ANOMALY_WINDOW_MINUTES',
            'default' => 60,
            'description' => 'Anomaly detection window for bulk delete (minutes)',
            'is_hard_cap' => false,
        ],

        // Security - IP Rate Limiting
        'IP_RATE_LIMIT_MAX_REQUESTS' => [
            'env_key' => 'IP_RATE_LIMIT_MAX_REQUESTS',
            'default' => 1000,
            'description' => 'Maximum requests per IP within decay window',
            'is_hard_cap' => true,
        ],
        'IP_RATE_LIMIT_DECAY_MINUTES' => [
            'env_key' => 'IP_RATE_LIMIT_DECAY_MINUTES',
            'default' => 1,
            'description' => 'IP rate limit decay window (minutes)',
            'is_hard_cap' => false,
        ],

        // Security - Anomaly Detection
        'ANOMALY_MAX_ACCOUNTS_PER_IP' => [
            'env_key' => 'ANOMALY_MAX_ACCOUNTS_PER_IP',
            'default' => 5,
            'description' => 'Maximum different accounts from same IP per minute',
            'is_hard_cap' => false,
        ],
        'ANOMALY_MAX_ACTIONS_PER_MINUTE' => [
            'env_key' => 'ANOMALY_MAX_ACTIONS_PER_MINUTE',
            'default' => 30,
            'description' => 'Maximum actions per minute triggering anomaly alert',
            'is_hard_cap' => false,
        ],
        'ANOMALY_PATTERN_WINDOW_MINUTES' => [
            'env_key' => 'ANOMALY_PATTERN_WINDOW_MINUTES',
            'default' => 5,
            'description' => 'Time window for pattern anomaly detection (minutes)',
            'is_hard_cap' => false,
        ],

        // Security - Session Monitoring
        'SESSION_MAX_CONCURRENT' => [
            'env_key' => 'SESSION_MAX_CONCURRENT',
            'default' => 3,
            'description' => 'Maximum concurrent sessions per user',
            'is_hard_cap' => false,
        ],
        'SESSION_TIMEOUT_MINUTES' => [
            'env_key' => 'SESSION_TIMEOUT_MINUTES',
            'default' => 60,
            'description' => 'Session timeout duration (minutes)',
            'is_hard_cap' => false,
        ],
        'SESSION_MAX_LOGIN_ATTEMPTS' => [
            'env_key' => 'SESSION_MAX_LOGIN_ATTEMPTS',
            'default' => 10,
            'description' => 'Maximum login attempts per IP per hour',
            'is_hard_cap' => false,
        ],

        // Security - IP Reputation
        'IP_REPUTATION_ENABLED' => [
            'env_key' => 'IP_REPUTATION_ENABLED',
            'default' => true,
            'description' => 'Enable IP reputation checking',
            'is_hard_cap' => false,
        ],
        'IP_REPUTATION_MAX_VIOLATIONS' => [
            'env_key' => 'IP_REPUTATION_MAX_VIOLATIONS',
            'default' => 10,
            'description' => 'Violations threshold for automatic IP blocking',
            'is_hard_cap' => false,
        ],
        'IP_REPUTATION_BLOCK_DURATION_HOURS' => [
            'env_key' => 'IP_REPUTATION_BLOCK_DURATION_HOURS',
            'default' => 24,
            'description' => 'IP block duration in hours',
            'is_hard_cap' => false,
        ],

        // Security - Device Tracking
        'MAX_DEVICES_PER_USER' => [
            'env_key' => 'MAX_DEVICES_PER_USER',
            'default' => 5,
            'description' => 'Maximum devices per user',
            'is_hard_cap' => false,
        ],
        'DEVICE_TRACKING_ENABLED' => [
            'env_key' => 'DEVICE_TRACKING_ENABLED',
            'default' => true,
            'description' => 'Enable device fingerprinting',
            'is_hard_cap' => false,
        ],

        // Super Admin
        'SUPER_BULK_DELETE_MAX_IDS' => [
            'env_key' => 'SUPER_BULK_DELETE_MAX_IDS',
            'default' => 10,
            'description' => 'Maximum IDs in super admin bulk delete request',
            'is_hard_cap' => true,
        ],
        'SUPER_BULK_DELETE_RATE_ATTEMPTS' => [
            'env_key' => 'SUPER_BULK_DELETE_RATE_ATTEMPTS',
            'default' => 3,
            'description' => 'Maximum super admin bulk delete requests within window',
            'is_hard_cap' => false,
        ],
        'SUPER_BULK_DELETE_RATE_MINUTES' => [
            'env_key' => 'SUPER_BULK_DELETE_RATE_MINUTES',
            'default' => 10,
            'description' => 'Rate limit window for super admin bulk delete (minutes)',
            'is_hard_cap' => false,
        ],
        'SUPER_BULK_DELETE_ANOMALY_THRESHOLD' => [
            'env_key' => 'SUPER_BULK_DELETE_ANOMALY_THRESHOLD',
            'default' => 5,
            'description' => 'Super admin bulk delete requests triggering anomaly',
            'is_hard_cap' => false,
        ],
        'SUPER_BULK_DELETE_ANOMALY_WINDOW_MINUTES' => [
            'env_key' => 'SUPER_BULK_DELETE_ANOMALY_WINDOW_MINUTES',
            'default' => 60,
            'description' => 'Anomaly detection window for super admin bulk delete',
            'is_hard_cap' => false,
        ],

        // Super Admin - User Creation
        'SUPER_USER_CREATION_RATE_ATTEMPTS' => [
            'env_key' => 'SUPER_USER_CREATION_RATE_ATTEMPTS',
            'default' => 3,
            'description' => 'Maximum user creation requests per super admin within rate limit window',
            'is_hard_cap' => false,
        ],
        'SUPER_USER_CREATION_RATE_MINUTES' => [
            'env_key' => 'SUPER_USER_CREATION_RATE_MINUTES',
            'default' => 10,
            'description' => 'Rate limit window for super admin user creation (minutes)',
            'is_hard_cap' => false,
        ],
        'SUPER_USER_CREATION_ANOMALY_THRESHOLD' => [
            'env_key' => 'SUPER_USER_CREATION_ANOMALY_THRESHOLD',
            'default' => 5,
            'description' => 'Super admin user creation requests triggering anomaly detection',
            'is_hard_cap' => false,
        ],
        'SUPER_USER_CREATION_ANOMALY_WINDOW_MINUTES' => [
            'env_key' => 'SUPER_USER_CREATION_ANOMALY_WINDOW_MINUTES',
            'default' => 60,
            'description' => 'Anomaly detection window for super admin user creation (minutes)',
            'is_hard_cap' => false,
        ],

        // Super Admin - User Deletion
        'SUPER_USER_DELETION_RATE_ATTEMPTS' => [
            'env_key' => 'SUPER_USER_DELETION_RATE_ATTEMPTS',
            'default' => 3,
            'description' => 'Maximum user deletion requests per super admin within rate limit window',
            'is_hard_cap' => false,
        ],
        'SUPER_USER_DELETION_RATE_MINUTES' => [
            'env_key' => 'SUPER_USER_DELETION_RATE_MINUTES',
            'default' => 10,
            'description' => 'Rate limit window for super admin user deletion (minutes)',
            'is_hard_cap' => false,
        ],
        'SUPER_USER_DELETION_ANOMALY_THRESHOLD' => [
            'env_key' => 'SUPER_USER_DELETION_ANOMALY_THRESHOLD',
            'default' => 5,
            'description' => 'Super admin user deletion requests triggering anomaly detection',
            'is_hard_cap' => false,
        ],
        'SUPER_USER_DELETION_ANOMALY_WINDOW_MINUTES' => [
            'env_key' => 'SUPER_USER_DELETION_ANOMALY_WINDOW_MINUTES',
            'default' => 60,
            'description' => 'Anomaly detection window for super admin user deletion (minutes)',
            'is_hard_cap' => false,
        ],

        // Penetration Test Protection - Global Creation Caps
        'SUPER_GLOBAL_CREATION_LIMIT_MAX' => [
            'env_key' => 'SUPER_GLOBAL_CREATION_LIMIT_MAX',
            'default' => 50,
            'description' => 'System-wide maximum users super admin may create within time window (penetration test protection)',
            'is_hard_cap' => true,
        ],
        'SUPER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES' => [
            'env_key' => 'SUPER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES',
            'default' => 60,
            'description' => 'Time window for global user creation limit (minutes)',
            'is_hard_cap' => false,
        ],
        'CUSTOMER_GLOBAL_CREATION_LIMIT_MAX' => [
            'env_key' => 'CUSTOMER_GLOBAL_CREATION_LIMIT_MAX',
            'default' => 100,
            'description' => 'Per-tenant maximum customers that may be created within time window (penetration test protection)',
            'is_hard_cap' => true,
        ],
        'CUSTOMER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES' => [
            'env_key' => 'CUSTOMER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES',
            'default' => 60,
            'description' => 'Time window for per-tenant customer creation limit (minutes)',
            'is_hard_cap' => false,
        ],

        // Automated Request Timing Detection
        'AUTOMATED_TIMING_MIN_INTERVAL_MS' => [
            'env_key' => 'AUTOMATED_TIMING_MIN_INTERVAL_MS',
            'default' => 500,
            'description' => 'Minimum interval between requests to detect automated tools (milliseconds)',
            'is_hard_cap' => false,
        ],
        'AUTOMATED_TIMING_MAX_CONSISTENT' => [
            'env_key' => 'AUTOMATED_TIMING_MAX_CONSISTENT',
            'default' => 10,
            'description' => 'Consistent fast requests triggering automated tool detection',
            'is_hard_cap' => false,
        ],
        'AUTOMATED_TIMING_WINDOW_SECONDS' => [
            'env_key' => 'AUTOMATED_TIMING_WINDOW_SECONDS',
            'default' => 60,
            'description' => 'Time window for automated timing detection (seconds)',
            'is_hard_cap' => false,
        ],

        // Real-Time Security Alerts
        'SECURITY_ALERTS_ENABLED' => [
            'env_key' => 'SECURITY_ALERTS_ENABLED',
            'default' => false,
            'description' => 'Enable real-time email alerts for critical security incidents',
            'is_hard_cap' => false,
        ],
        'SECURITY_ALERT_RECIPIENTS' => [
            'env_key' => 'SECURITY_ALERT_RECIPIENTS',
            'default' => '',
            'description' => 'Comma-separated email addresses for security alerts',
            'is_hard_cap' => false,
        ],

        // Time-Based Anomaly Detection
        'TIME_BASED_ANOMALY_ENABLED' => [
            'env_key' => 'TIME_BASED_ANOMALY_ENABLED',
            'default' => true,
            'description' => 'Enable time-based anomaly detection (unusual activity hours)',
            'is_hard_cap' => false,
        ],
        'TIME_BASED_BUSINESS_HOURS_START' => [
            'env_key' => 'TIME_BASED_BUSINESS_HOURS_START',
            'default' => 9,
            'description' => 'Business hours start (hour 0-23)',
            'is_hard_cap' => false,
        ],
        'TIME_BASED_BUSINESS_HOURS_END' => [
            'env_key' => 'TIME_BASED_BUSINESS_HOURS_END',
            'default' => 17,
            'description' => 'Business hours end (hour 0-23)',
            'is_hard_cap' => false,
        ],
        'TIME_BASED_MIN_ACTIVITY_COUNT' => [
            'env_key' => 'TIME_BASED_MIN_ACTIVITY_COUNT',
            'default' => 10,
            'description' => 'Minimum activity count before pattern detection starts',
            'is_hard_cap' => false,
        ],
        'TIME_BASED_USUAL_HOUR_THRESHOLD' => [
            'env_key' => 'TIME_BASED_USUAL_HOUR_THRESHOLD',
            'default' => 3,
            'description' => 'Minimum activity count per hour to be considered usual',
            'is_hard_cap' => false,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding platform settings...');

        foreach ($this->platformDefaults as $key => $config) {
            $value = env($config['env_key'], $config['default']);

            // Determine value type
            $valueType = $this->getValueType($value);

            // Serialize value
            $serializedValue = $this->serializeValue($value, $valueType);

            Setting::updateOrCreate(
                [
                    'key' => $key,
                    'tenant_id' => null, // Platform-level setting
                ],
                [
                    'value' => $serializedValue,
                    'value_type' => $valueType,
                    'description' => $config['description'],
                    'is_hard_cap' => $config['is_hard_cap'],
                    'created_by' => null, // System seed
                    'updated_by' => null,
                ]
            );

            $this->command->info("  ✓ {$key}: {$value}");
        }

        $this->command->info('Platform settings seeded successfully.');

        // Warm cache for all platform settings
        $this->warmCache();
    }

    /**
     * Warm cache for all platform settings.
     */
    protected function warmCache(): void
    {
        $this->command->info('Warming cache for platform settings...');

        $settings = Setting::whereNull('tenant_id')->get();

        foreach ($settings as $setting) {
            // Cache the setting value
            Cache::forever("setting:platform:{$setting->key}", $setting->getTypedValue());

            // Cache hard cap if applicable
            if ($setting->is_hard_cap) {
                Cache::forever("setting:hard_cap:{$setting->key}", $setting->getTypedValue());
            }
        }

        $this->command->info('Cache warmed successfully.');
    }

    /**
     * Get the type of a value.
     */
    protected function getValueType(mixed $value): string
    {
        if (is_numeric($value) && strpos($value, '.') !== false) {
            return 'float';
        }

        if (is_numeric($value)) {
            return 'integer';
        }

        if (in_array(strtolower($value), ['true', 'false', '1', '0'])) {
            return 'boolean';
        }

        return 'string';
    }

    /**
     * Serialize a value for storage.
     */
    protected function serializeValue(mixed $value, string $valueType): string
    {
        if ($valueType === 'boolean') {
            return in_array(strtolower($value), ['true', '1']) ? '1' : '0';
        }

        return (string) $value;
    }
}
