<?php

namespace App\Services;

use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Hierarchical Settings Service
 *
 * Provides cascading lookup for configuration values:
 * 1. Tenant-specific override (if exists)
 * 2. Platform default (if exists)
 * 3. Config/.env fallback (legacy)
 *
 * Also enforces safety validation to prevent tenant settings
 * from exceeding platform hard caps.
 */
class SettingsService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * Get a setting value with hierarchical resolution.
     *
     * @param string $key Setting key (e.g., 'BILL_DAILY_QUOTA')
     * @param int|null $tenantId Tenant ID for tenant-specific lookup
     * @param mixed $default Default value if no setting found
     * @return mixed
     */
    public function get(string $key, ?int $tenantId = null, mixed $default = null): mixed
    {
        // Try tenant-specific override first
        if ($tenantId) {
            $tenantValue = $this->getTenantSetting($key, $tenantId);
            if ($tenantValue !== null) {
                // Validate against platform hard cap
                if (!$this->isValidAgainstHardCap($key, $tenantValue)) {
                    Log::warning('Tenant setting exceeds platform hard cap, using platform default', [
                        'key' => $key,
                        'tenant_id' => $tenantId,
                        'tenant_value' => $tenantValue,
                    ]);
                    return $this->getPlatformSetting($key) ?? $this->getConfigFallback($key, $default);
                }
                return $tenantValue;
            }
        }

        // Fall back to platform default
        $platformValue = $this->getPlatformSetting($key);
        if ($platformValue !== null) {
            return $platformValue;
        }

        // Fall back to config/.env
        return $this->getConfigFallback($key, $default);
    }

    /**
     * Get a tenant-specific setting.
     *
     * @param string $key
     * @param int $tenantId
     * @return mixed|null
     */
    public function getTenantSetting(string $key, int $tenantId): mixed
    {
        $cacheKey = "setting:tenant:{$tenantId}:{$key}";

        return Cache::remember($cacheKey, 3600, function () use ($key, $tenantId) {
            $setting = Setting::where('key', $key)
                ->where('tenant_id', $tenantId)
                ->first();

            return $setting?->getTypedValue();
        });
    }

    /**
     * Get a platform-level setting.
     *
     * @param string $key
     * @return mixed|null
     */
    public function getPlatformSetting(string $key): mixed
    {
        $cacheKey = "setting:platform:{$key}";

        return Cache::rememberForever($cacheKey, function () use ($key) {
            $setting = Setting::where('key', $key)
                ->whereNull('tenant_id')
                ->first();

            return $setting?->getTypedValue();
        });
    }

    /**
     * Get the platform hard cap for a setting key.
     *
     * @param string $key
     * @return mixed|null
     */
    public function getHardCap(string $key): mixed
    {
        $cacheKey = "setting:hard_cap:{$key}";

        return Cache::rememberForever($cacheKey, function () use ($key) {
            $setting = Setting::where('key', $key)
                ->whereNull('tenant_id')
                ->where('is_hard_cap', true)
                ->first();

            return $setting?->getTypedValue();
        });
    }

    /**
     * Check if a tenant setting value is valid against platform hard caps.
     *
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    protected function isValidAgainstHardCap(string $key, mixed $value): bool
    {
        $hardCap = $this->getHardCap($key);

        if ($hardCap === null) {
            return true; // No hard cap defined
        }

        // For numeric values, ensure tenant value doesn't exceed hard cap
        if (is_numeric($value) && is_numeric($hardCap)) {
            return $value <= $hardCap;
        }

        return true;
    }

    /**
     * Get fallback value from config/.env.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    protected function getConfigFallback(string $key, mixed $default = null): mixed
    {
        // Use dynamic config path from metadata
        $metadata = $this->getPlatformMetadata();
        $configPath = $metadata[$key]['config_path'] ?? null;

        if ($configPath) {
            return config($configPath, $default);
        }

        return $default;
    }

    /**
     * Set a platform-level setting.
     *
     * @param string $key
     * @param mixed $value
     * @param int $userId
     * @param bool $isHardCap
     * @param string|null $description
     * @return Setting
     */
    public function setPlatformSetting(
        string $key,
        mixed $value,
        int $userId,
        bool $isHardCap = false,
        ?string $description = null
    ): Setting {
        return DB::transaction(function () use ($key, $value, $userId, $isHardCap, $description) {
            $setting = Setting::updateOrCreate(
                [
                    'key' => $key,
                    'tenant_id' => null,
                ],
                [
                    'value' => $this->serializeValue($value),
                    'value_type' => $this->getValueType($value),
                    'description' => $description,
                    'is_hard_cap' => $isHardCap,
                    'updated_by' => $userId,
                ]
            );

            // Set created_by if this is a new setting
            if ($setting->wasRecentlyCreated) {
                $setting->created_by = $userId;
                $setting->save();
            }

            // Clear cache
            $this->clearPlatformCache($key);

            // Audit log
            $this->auditService->record([
                'user_id' => $userId,
                'action' => 'platform_setting_updated',
                'severity' => 'info',
                'auditable_type' => Setting::class,
                'auditable_id' => $setting->id,
                'meta' => [
                    'key' => $key,
                    'old_value' => $setting->getOriginal('value'),
                    'new_value' => $value,
                    'is_hard_cap' => $isHardCap,
                ],
            ]);

            Log::info('Platform setting updated', [
                'key' => $key,
                'value' => $value,
                'user_id' => $userId,
                'is_hard_cap' => $isHardCap,
            ]);

            return $setting;
        });
    }

    /**
     * Set a tenant-specific setting.
     *
     * @param string $key
     * @param int $tenantId
     * @param mixed $value
     * @param int $userId
     * @param string|null $description
     * @return Setting
     * @throws \Exception If value exceeds platform hard cap
     */
    public function setTenantSetting(
        string $key,
        int $tenantId,
        mixed $value,
        int $userId,
        ?string $description = null
    ): Setting {
        // Validate against platform hard cap
        if (!$this->isValidAgainstHardCap($key, $value)) {
            $hardCap = $this->getHardCap($key);
            throw new \Exception("Cannot set tenant value {$value} for {$key}: exceeds platform hard cap of {$hardCap}");
        }

        return DB::transaction(function () use ($key, $tenantId, $value, $userId, $description) {
            $setting = Setting::updateOrCreate(
                [
                    'key' => $key,
                    'tenant_id' => $tenantId,
                ],
                [
                    'value' => $this->serializeValue($value),
                    'value_type' => $this->getValueType($value),
                    'description' => $description,
                    'is_hard_cap' => false, // Tenant settings cannot be hard caps
                    'updated_by' => $userId,
                ]
            );

            // Set created_by if this is a new setting
            if ($setting->wasRecentlyCreated) {
                $setting->created_by = $userId;
                $setting->save();
            }

            // Clear cache
            $this->clearTenantCache($tenantId, $key);

            // Audit log
            $this->auditService->record([
                'user_id' => $userId,
                'action' => 'tenant_setting_updated',
                'severity' => 'info',
                'auditable_type' => Setting::class,
                'auditable_id' => $setting->id,
                'meta' => [
                    'key' => $key,
                    'tenant_id' => $tenantId,
                    'old_value' => $setting->getOriginal('value'),
                    'new_value' => $value,
                ],
            ]);

            Log::info('Tenant setting updated', [
                'key' => $key,
                'tenant_id' => $tenantId,
                'value' => $value,
                'user_id' => $userId,
            ]);

            return $setting;
        });
    }

    /**
     * Delete a tenant-specific setting (revert to platform default).
     *
     * @param string $key
     * @param int $tenantId
     * @param int $userId
     * @return bool
     */
    public function deleteTenantSetting(string $key, int $tenantId, int $userId): bool
    {
        return DB::transaction(function () use ($key, $tenantId, $userId) {
            $setting = Setting::where('key', $key)
                ->where('tenant_id', $tenantId)
                ->first();

            if (!$setting) {
                return false;
            }

            $oldValue = $setting->value;
            $settingId = $setting->id;

            $setting->delete();

            // Clear cache
            $this->clearTenantCache($tenantId, $key);

            // Audit log
            $this->auditService->record([
                'user_id' => $userId,
                'action' => 'tenant_setting_deleted',
                'severity' => 'info',
                'auditable_type' => Setting::class,
                'auditable_id' => $settingId,
                'meta' => [
                    'key' => $key,
                    'tenant_id' => $tenantId,
                    'old_value' => $oldValue,
                ],
            ]);

            Log::info('Tenant setting deleted (reverted to platform default)', [
                'key' => $key,
                'tenant_id' => $tenantId,
                'user_id' => $userId,
            ]);

            return true;
        });
    }

    /**
     * Get all platform settings.
     *
     * @return array
     */
    public function getAllPlatformSettings(): array
    {
        return Setting::whereNull('tenant_id')
            ->get()
            ->mapWithKeys(function ($setting) {
                return [$setting->key => $setting->getTypedValue()];
            })
            ->toArray();
    }

    /**
     * Get all settings for a tenant (including platform defaults as fallback).
     *
     * @param int $tenantId
     * @return array
     */
    public function getAllTenantSettings(int $tenantId): array
    {
        $platformSettings = $this->getAllPlatformSettings();
        $tenantOverrides = Setting::where('tenant_id', $tenantId)
            ->get()
            ->mapWithKeys(function ($setting) {
                return [$setting->key => $setting->getTypedValue()];
            })
            ->toArray();

        return array_merge($platformSettings, $tenantOverrides);
    }

    /**
     * Clear platform setting cache.
     *
     * @param string $key
     * @return void
     */
    protected function clearPlatformCache(string $key): void
    {
        Cache::forget("setting:platform:{$key}");
        Cache::forget("setting:hard_cap:{$key}");
    }

    /**
     * Clear tenant setting cache.
     *
     * @param int $tenantId
     * @param string $key
     * @return void
     */
    protected function clearTenantCache(int $tenantId, string $key): void
    {
        Cache::forget("setting:tenant:{$tenantId}:{$key}");
    }

    /**
     * Serialize a value for storage.
     *
     * @param mixed $value
     * @return string
     */
    protected function serializeValue(mixed $value): string
    {
        if (is_array($value) || is_object($value)) {
            return json_encode($value);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return (string) $value;
    }

    /**
     * Get the type of a value.
     *
     * @param mixed $value
     * @return string
     */
    protected function getValueType(mixed $value): string
    {
        if (is_array($value) || is_object($value)) {
            return 'json';
        }

        if (is_bool($value)) {
            return 'boolean';
        }

        if (is_int($value)) {
            return 'integer';
        }

        if (is_float($value)) {
            return 'float';
        }

        return 'string';
    }

    /**
     * Get platform setting schema (defaults and types).
     *
     * @return array
     */
    protected function getPlatformSchema(): array
    {
        return [
            // Payments
            'PAYMENT_DAILY_QUOTA' => ['type' => 'integer', 'default' => 50],
            'PAYMENT_DAILY_QUOTA_TENANT' => ['type' => 'integer', 'default' => 500],
            'PAYMENT_ADJUSTMENT_APPROVAL_THRESHOLD' => ['type' => 'integer', 'default' => 1000],

            // Bills
            'BILL_DAILY_QUOTA' => ['type' => 'integer', 'default' => 30],
            'BILL_DAILY_QUOTA_TENANT' => ['type' => 'integer', 'default' => 300],
            'BILL_MANUAL_CREATION_APPROVAL_THRESHOLD' => ['type' => 'float', 'default' => 5000],
            'BILL_VOIDING_APPROVAL_THRESHOLD' => ['type' => 'float', 'default' => 1000],

            // Meter Readings
            'METER_READING_ANOMALY_THRESHOLD' => ['type' => 'integer', 'default' => 20],
            'METER_READING_DAILY_QUOTA' => ['type' => 'integer', 'default' => 100],
            'METER_READING_DAILY_QUOTA_TENANT' => ['type' => 'integer', 'default' => 1000],

            // Customers - Batch Import
            'CUSTOMER_IMPORT_MAX_ROWS' => ['type' => 'integer', 'default' => 50],
            'CUSTOMER_IMPORT_RATE_ATTEMPTS' => ['type' => 'integer', 'default' => 2],
            'CUSTOMER_IMPORT_RATE_MINUTES' => ['type' => 'integer', 'default' => 1],
            'CUSTOMER_IMPORT_ANOMALY_THRESHOLD' => ['type' => 'integer', 'default' => 5],
            'CUSTOMER_IMPORT_ANOMALY_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 60],

            // Customers - Individual Creation
            'CUSTOMER_CREATION_RATE_ATTEMPTS' => ['type' => 'integer', 'default' => 5],
            'CUSTOMER_CREATION_RATE_MINUTES' => ['type' => 'integer', 'default' => 1],
            'CUSTOMER_CREATION_ANOMALY_THRESHOLD' => ['type' => 'integer', 'default' => 5],
            'CUSTOMER_CREATION_ANOMALY_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 60],

            // Customers - Individual Deletion
            'CUSTOMER_DELETION_RATE_ATTEMPTS' => ['type' => 'integer', 'default' => 3],
            'CUSTOMER_DELETION_RATE_MINUTES' => ['type' => 'integer', 'default' => 10],
            'CUSTOMER_DELETION_ANOMALY_THRESHOLD' => ['type' => 'integer', 'default' => 5],
            'CUSTOMER_DELETION_ANOMALY_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 60],

            // Customers - Daily Deletion Quota
            'CUSTOMERS_DAILY_DELETION_QUOTA' => ['type' => 'integer', 'default' => 50],
            'CUSTOMER_BULK_DELETE_SOFT_THRESHOLD' => ['type' => 'integer', 'default' => 10],

            // Customers - Bulk Delete
            'CUSTOMER_BULK_DELETE_MAX_IDS' => ['type' => 'integer', 'default' => 3],
            'CUSTOMER_BULK_DELETE_RATE_ATTEMPTS' => ['type' => 'integer', 'default' => 15],
            'CUSTOMER_BULK_DELETE_RATE_MINUTES' => ['type' => 'integer', 'default' => 1],
            'CUSTOMER_BULK_DELETE_ANOMALY_THRESHOLD' => ['type' => 'integer', 'default' => 3],
            'CUSTOMER_BULK_DELETE_ANOMALY_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 60],

            // Security - IP Rate Limiting
            'IP_RATE_LIMIT_MAX_REQUESTS' => ['type' => 'integer', 'default' => 1000],
            'IP_RATE_LIMIT_DECAY_MINUTES' => ['type' => 'integer', 'default' => 1],

            // Security - Anomaly Detection
            'ANOMALY_MAX_ACCOUNTS_PER_IP' => ['type' => 'integer', 'default' => 5],
            'ANOMALY_MAX_ACTIONS_PER_MINUTE' => ['type' => 'integer', 'default' => 30],
            'ANOMALY_PATTERN_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 5],

            // Security - Session Monitoring
            'SESSION_MAX_CONCURRENT' => ['type' => 'integer', 'default' => 3],
            'SESSION_TIMEOUT_MINUTES' => ['type' => 'integer', 'default' => 60],
            'SESSION_MAX_LOGIN_ATTEMPTS' => ['type' => 'integer', 'default' => 10],

            // Security - IP Reputation
            'IP_REPUTATION_ENABLED' => ['type' => 'boolean', 'default' => true],
            'IP_REPUTATION_MAX_VIOLATIONS' => ['type' => 'integer', 'default' => 10],
            'IP_REPUTATION_BLOCK_DURATION_HOURS' => ['type' => 'integer', 'default' => 24],

            // Security - Device Tracking
            'MAX_DEVICES_PER_USER' => ['type' => 'integer', 'default' => 5],
            'DEVICE_TRACKING_ENABLED' => ['type' => 'boolean', 'default' => true],

            // Super Admin
            'SUPER_BULK_DELETE_MAX_IDS' => ['type' => 'integer', 'default' => 10],
            'SUPER_BULK_DELETE_RATE_ATTEMPTS' => ['type' => 'integer', 'default' => 3],
            'SUPER_BULK_DELETE_RATE_MINUTES' => ['type' => 'integer', 'default' => 10],
            'SUPER_BULK_DELETE_ANOMALY_THRESHOLD' => ['type' => 'integer', 'default' => 5],
            'SUPER_BULK_DELETE_ANOMALY_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 60],

            // Super Admin - User Creation
            'SUPER_USER_CREATION_RATE_ATTEMPTS' => ['type' => 'integer', 'default' => 3],
            'SUPER_USER_CREATION_RATE_MINUTES' => ['type' => 'integer', 'default' => 10],
            'SUPER_USER_CREATION_ANOMALY_THRESHOLD' => ['type' => 'integer', 'default' => 5],
            'SUPER_USER_CREATION_ANOMALY_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 60],

            // Super Admin - User Deletion
            'SUPER_USER_DELETION_RATE_ATTEMPTS' => ['type' => 'integer', 'default' => 3],
            'SUPER_USER_DELETION_RATE_MINUTES' => ['type' => 'integer', 'default' => 10],
            'SUPER_USER_DELETION_ANOMALY_THRESHOLD' => ['type' => 'integer', 'default' => 5],
            'SUPER_USER_DELETION_ANOMALY_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 60],

            // Penetration Test Protection - Global Creation Caps
            'SUPER_GLOBAL_CREATION_LIMIT_MAX' => ['type' => 'integer', 'default' => 50],
            'SUPER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 60],
            'CUSTOMER_GLOBAL_CREATION_LIMIT_MAX' => ['type' => 'integer', 'default' => 100],
            'CUSTOMER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES' => ['type' => 'integer', 'default' => 60],

            // Automated Request Timing Detection
            'AUTOMATED_TIMING_MIN_INTERVAL_MS' => ['type' => 'integer', 'default' => 500],
            'AUTOMATED_TIMING_MAX_CONSISTENT' => ['type' => 'integer', 'default' => 10],
            'AUTOMATED_TIMING_WINDOW_SECONDS' => ['type' => 'integer', 'default' => 60],

            // Real-Time Security Alerts
            'SECURITY_ALERTS_ENABLED' => ['type' => 'boolean', 'default' => false],
            'SECURITY_ALERT_RECIPIENTS' => ['type' => 'string', 'default' => ''],

            // Time-Based Anomaly Detection
            'TIME_BASED_ANOMALY_ENABLED' => ['type' => 'boolean', 'default' => true],
            'TIME_BASED_BUSINESS_HOURS_START' => ['type' => 'integer', 'default' => 9],
            'TIME_BASED_BUSINESS_HOURS_END' => ['type' => 'integer', 'default' => 17],
            'TIME_BASED_MIN_ACTIVITY_COUNT' => ['type' => 'integer', 'default' => 10],
            'TIME_BASED_USUAL_HOUR_THRESHOLD' => ['type' => 'integer', 'default' => 3],
        ];
    }

    /**
     * Get full platform setting metadata for UI/runtime use.
     *
     * @return array
     */
    public function getPlatformMetadata(): array
    {
        return [
            // Payments
            'PAYMENT_DAILY_QUOTA' => [
                'type' => 'integer',
                'default' => 50,
                'description' => 'Maximum number of payments a single user may create in a 24-hour rolling window',
                'category' => 'payments',
                'min' => 0,
                'max' => 10000,
                'is_hard_cap' => false,
                'config_path' => 'bills.payment_daily_quota',
                'requires_restart' => false,
            ],
            'PAYMENT_DAILY_QUOTA_TENANT' => [
                'type' => 'integer',
                'default' => 500,
                'description' => 'Maximum number of payments a single tenant may create in a 24-hour rolling window',
                'category' => 'payments',
                'min' => 0,
                'max' => 100000,
                'is_hard_cap' => true,
                'config_path' => 'bills.payment_daily_quota_tenant',
                'requires_restart' => false,
            ],
            'PAYMENT_ADJUSTMENT_APPROVAL_THRESHOLD' => [
                'type' => 'integer',
                'default' => 1000,
                'description' => 'Payment adjustment amount requiring admin approval',
                'category' => 'payments',
                'min' => 0,
                'max' => 100000,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Bills
            'BILL_DAILY_QUOTA' => [
                'type' => 'integer',
                'default' => 30,
                'description' => 'Maximum number of bills a single user may create/void in a 24-hour rolling window',
                'category' => 'bills',
                'min' => 0,
                'max' => 10000,
                'is_hard_cap' => false,
                'config_path' => 'bills.bill_daily_quota',
                'requires_restart' => false,
            ],
            'BILL_DAILY_QUOTA_TENANT' => [
                'type' => 'integer',
                'default' => 300,
                'description' => 'Maximum number of bills a single tenant may create/void in a 24-hour rolling window',
                'category' => 'bills',
                'min' => 0,
                'max' => 100000,
                'is_hard_cap' => true,
                'config_path' => 'bills.bill_daily_quota_tenant',
                'requires_restart' => false,
            ],
            'BILL_MANUAL_CREATION_APPROVAL_THRESHOLD' => [
                'type' => 'float',
                'default' => 5000,
                'description' => 'Manual bill creation amount requiring admin approval',
                'category' => 'bills',
                'min' => 0,
                'max' => 1000000,
                'is_hard_cap' => true,
                'config_path' => 'bills.bill_manual_creation_approval_threshold',
                'requires_restart' => false,
            ],
            'BILL_VOIDING_APPROVAL_THRESHOLD' => [
                'type' => 'float',
                'default' => 1000,
                'description' => 'Bill voiding amount requiring admin approval',
                'category' => 'bills',
                'min' => 0,
                'max' => 1000000,
                'is_hard_cap' => false,
                'config_path' => 'bills.bill_voiding_approval_threshold',
                'requires_restart' => false,
            ],

            // Meter Readings
            'METER_READING_ANOMALY_THRESHOLD' => [
                'type' => 'integer',
                'default' => 20,
                'description' => 'Meter reading anomaly detection threshold (percentage)',
                'category' => 'meter_readings',
                'min' => 0,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'METER_READING_DAILY_QUOTA' => [
                'type' => 'integer',
                'default' => 100,
                'description' => 'Maximum number of meter readings a single user may submit in a 24-hour rolling window',
                'category' => 'meter_readings',
                'min' => 0,
                'max' => 10000,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'METER_READING_DAILY_QUOTA_TENANT' => [
                'type' => 'integer',
                'default' => 1000,
                'description' => 'Maximum number of meter readings a single tenant may submit in a 24-hour rolling window',
                'category' => 'meter_readings',
                'min' => 0,
                'max' => 100000,
                'is_hard_cap' => true,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Customers - Batch Import
            'CUSTOMER_IMPORT_MAX_ROWS' => [
                'type' => 'integer',
                'default' => 50,
                'description' => 'Maximum number of customer rows allowed in a single CSV/Excel import',
                'category' => 'customer_import',
                'min' => 1,
                'max' => 10000,
                'is_hard_cap' => true,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_IMPORT_RATE_ATTEMPTS' => [
                'type' => 'integer',
                'default' => 2,
                'description' => 'Maximum import requests per user within rate limit window',
                'category' => 'customer_import',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_IMPORT_RATE_MINUTES' => [
                'type' => 'integer',
                'default' => 1,
                'description' => 'Rate limit window for import requests (minutes)',
                'category' => 'customer_import',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_IMPORT_ANOMALY_THRESHOLD' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Import requests triggering anomaly detection within window',
                'category' => 'customer_import',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_IMPORT_ANOMALY_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Anomaly detection window for import requests (minutes)',
                'category' => 'customer_import',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Customers - Individual Creation
            'CUSTOMER_CREATION_RATE_ATTEMPTS' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Maximum customer creation requests per user within rate limit window',
                'category' => 'customer_creation',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_CREATION_RATE_MINUTES' => [
                'type' => 'integer',
                'default' => 1,
                'description' => 'Rate limit window for customer creation (minutes)',
                'category' => 'customer_creation',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_CREATION_ANOMALY_THRESHOLD' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Customer creation requests triggering anomaly detection',
                'category' => 'customer_creation',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_CREATION_ANOMALY_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Anomaly detection window for customer creation (minutes)',
                'category' => 'customer_creation',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Customers - Individual Deletion
            'CUSTOMER_DELETION_RATE_ATTEMPTS' => [
                'type' => 'integer',
                'default' => 3,
                'description' => 'Maximum customer deletion requests per user within rate limit window',
                'category' => 'customer_deletion',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_DELETION_RATE_MINUTES' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Rate limit window for customer deletion (minutes)',
                'category' => 'customer_deletion',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_DELETION_ANOMALY_THRESHOLD' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Customer deletion requests triggering anomaly detection',
                'category' => 'customer_deletion',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_DELETION_ANOMALY_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Anomaly detection window for customer deletion (minutes)',
                'category' => 'customer_deletion',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Customers - Daily Deletion Quota
            'CUSTOMERS_DAILY_DELETION_QUOTA' => [
                'type' => 'integer',
                'default' => 50,
                'description' => 'Maximum customers a single user may delete in a 24-hour rolling window',
                'category' => 'customer_deletion',
                'min' => 0,
                'max' => 10000,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_BULK_DELETE_SOFT_THRESHOLD' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Bulk delete count triggering soft deletion (requires approval)',
                'category' => 'customer_deletion',
                'min' => 0,
                'max' => 10000,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Customers - Bulk Delete
            'CUSTOMER_BULK_DELETE_MAX_IDS' => [
                'type' => 'integer',
                'default' => 3,
                'description' => 'Maximum customer IDs allowed in a single bulk delete request',
                'category' => 'customer_bulk_delete',
                'min' => 1,
                'max' => 10000,
                'is_hard_cap' => true,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_BULK_DELETE_RATE_ATTEMPTS' => [
                'type' => 'integer',
                'default' => 15,
                'description' => 'Maximum bulk delete requests per user within rate limit window',
                'category' => 'customer_bulk_delete',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_BULK_DELETE_RATE_MINUTES' => [
                'type' => 'integer',
                'default' => 1,
                'description' => 'Rate limit window for bulk delete requests (minutes)',
                'category' => 'customer_bulk_delete',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_BULK_DELETE_ANOMALY_THRESHOLD' => [
                'type' => 'integer',
                'default' => 3,
                'description' => 'Bulk delete requests triggering anomaly detection',
                'category' => 'customer_bulk_delete',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'CUSTOMER_BULK_DELETE_ANOMALY_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Anomaly detection window for bulk delete (minutes)',
                'category' => 'customer_bulk_delete',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Security - IP Rate Limiting
            'IP_RATE_LIMIT_MAX_REQUESTS' => [
                'type' => 'integer',
                'default' => 1000,
                'description' => 'Maximum requests per IP within decay window',
                'category' => 'rate_limiting',
                'min' => 1,
                'max' => 100000,
                'is_hard_cap' => true,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'IP_RATE_LIMIT_DECAY_MINUTES' => [
                'type' => 'integer',
                'default' => 1,
                'description' => 'IP rate limit decay window (minutes)',
                'category' => 'rate_limiting',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Security - Anomaly Detection
            'ANOMALY_MAX_ACCOUNTS_PER_IP' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Maximum different accounts from same IP per minute',
                'category' => 'anomaly_detection',
                'min' => 1,
                'max' => 1000,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'ANOMALY_MAX_ACTIONS_PER_MINUTE' => [
                'type' => 'integer',
                'default' => 30,
                'description' => 'Maximum actions per minute triggering anomaly alert',
                'category' => 'anomaly_detection',
                'min' => 1,
                'max' => 10000,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'ANOMALY_PATTERN_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Time window for pattern anomaly detection (minutes)',
                'category' => 'anomaly_detection',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Security - Session Monitoring
            'SESSION_MAX_CONCURRENT' => [
                'type' => 'integer',
                'default' => 3,
                'description' => 'Maximum concurrent sessions per user',
                'category' => 'access_control',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SESSION_TIMEOUT_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Session timeout duration (minutes)',
                'category' => 'access_control',
                'min' => 5,
                'max' => 10080,
                'is_hard_cap' => false,
                'config_path' => 'session.lifetime',
                'requires_restart' => true,
            ],
            'SESSION_MAX_LOGIN_ATTEMPTS' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Maximum login attempts per IP per hour',
                'category' => 'access_control',
                'min' => 1,
                'max' => 1000,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Security - IP Reputation
            'IP_REPUTATION_ENABLED' => [
                'type' => 'boolean',
                'default' => true,
                'description' => 'Enable IP reputation checking',
                'category' => 'ip_reputation',
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'IP_REPUTATION_MAX_VIOLATIONS' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Violations threshold for automatic IP blocking',
                'category' => 'ip_reputation',
                'min' => 1,
                'max' => 1000,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'IP_REPUTATION_BLOCK_DURATION_HOURS' => [
                'type' => 'integer',
                'default' => 24,
                'description' => 'IP block duration in hours',
                'category' => 'ip_reputation',
                'min' => 1,
                'max' => 8760,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Security - Device Tracking
            'MAX_DEVICES_PER_USER' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Maximum devices per user',
                'category' => 'access_control',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'DEVICE_TRACKING_ENABLED' => [
                'type' => 'boolean',
                'default' => true,
                'description' => 'Enable device fingerprinting',
                'category' => 'access_control',
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Super Admin - Bulk Delete
            'SUPER_BULK_DELETE_MAX_IDS' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Maximum IDs in super admin bulk delete request',
                'category' => 'super_admin_bulk_delete',
                'min' => 1,
                'max' => 10000,
                'is_hard_cap' => true,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_BULK_DELETE_RATE_ATTEMPTS' => [
                'type' => 'integer',
                'default' => 3,
                'description' => 'Maximum super admin bulk delete requests within window',
                'category' => 'super_admin_bulk_delete',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_BULK_DELETE_RATE_MINUTES' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Rate limit window for super admin bulk delete (minutes)',
                'category' => 'super_admin_bulk_delete',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_BULK_DELETE_ANOMALY_THRESHOLD' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Super admin bulk delete requests triggering anomaly',
                'category' => 'super_admin_bulk_delete',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_BULK_DELETE_ANOMALY_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Anomaly detection window for super admin bulk delete',
                'category' => 'super_admin_bulk_delete',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Super Admin - User Creation
            'SUPER_USER_CREATION_RATE_ATTEMPTS' => [
                'type' => 'integer',
                'default' => 3,
                'description' => 'Maximum user creation requests per super admin within rate limit window',
                'category' => 'super_admin_user_creation',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_USER_CREATION_RATE_MINUTES' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Rate limit window for super admin user creation (minutes)',
                'category' => 'super_admin_user_creation',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_USER_CREATION_ANOMALY_THRESHOLD' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Super admin user creation requests triggering anomaly detection',
                'category' => 'super_admin_user_creation',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_USER_CREATION_ANOMALY_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Anomaly detection window for super admin user creation (minutes)',
                'category' => 'super_admin_user_creation',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Super Admin - User Deletion
            'SUPER_USER_DELETION_RATE_ATTEMPTS' => [
                'type' => 'integer',
                'default' => 3,
                'description' => 'Maximum user deletion requests per super admin within rate limit window',
                'category' => 'super_admin_user_deletion',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_USER_DELETION_RATE_MINUTES' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Rate limit window for super admin user deletion (minutes)',
                'category' => 'super_admin_user_deletion',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_USER_DELETION_ANOMALY_THRESHOLD' => [
                'type' => 'integer',
                'default' => 5,
                'description' => 'Super admin user deletion requests triggering anomaly detection',
                'category' => 'super_admin_user_deletion',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'SUPER_USER_DELETION_ANOMALY_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Anomaly detection window for super admin user deletion (minutes)',
                'category' => 'super_admin_user_deletion',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],

            // Penetration Test Protection - Global Creation Caps
            'SUPER_GLOBAL_CREATION_LIMIT_MAX' => [
                'type' => 'integer',
                'default' => 50,
                'description' => 'System-wide maximum users super admin may create within time window (penetration test protection)',
                'category' => 'security_policies',
                'min' => 0,
                'max' => 10000,
                'is_hard_cap' => true,
                'config_path' => 'superadmin.global_creation_limit_max_creations',
                'requires_restart' => false,
            ],
            'SUPER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Time window for global user creation limit (minutes)',
                'category' => 'security_policies',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => 'superadmin.global_creation_limit_window_minutes',
                'requires_restart' => false,
            ],
            'CUSTOMER_GLOBAL_CREATION_LIMIT_MAX' => [
                'type' => 'integer',
                'default' => 100,
                'description' => 'Per-tenant maximum customers that may be created within time window (penetration test protection)',
                'category' => 'security_policies',
                'min' => 0,
                'max' => 10000,
                'is_hard_cap' => true,
                'config_path' => 'customers.global_creation_limit_max_creations',
                'requires_restart' => false,
            ],
            'CUSTOMER_GLOBAL_CREATION_LIMIT_WINDOW_MINUTES' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Time window for per-tenant customer creation limit (minutes)',
                'category' => 'security_policies',
                'min' => 1,
                'max' => 1440,
                'is_hard_cap' => false,
                'config_path' => 'customers.global_creation_limit_window_minutes',
                'requires_restart' => false,
            ],

            // Automated Request Timing Detection
            'AUTOMATED_TIMING_MIN_INTERVAL_MS' => [
                'type' => 'integer',
                'default' => 500,
                'description' => 'Minimum interval between requests to detect automated tools (milliseconds)',
                'category' => 'automated_timing',
                'min' => 100,
                'max' => 10000,
                'is_hard_cap' => false,
                'config_path' => 'security.automated_timing_min_interval_ms',
                'requires_restart' => false,
            ],
            'AUTOMATED_TIMING_MAX_CONSISTENT' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Consistent fast requests triggering automated tool detection',
                'category' => 'automated_timing',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => 'security.automated_timing_max_consistent',
                'requires_restart' => false,
            ],
            'AUTOMATED_TIMING_WINDOW_SECONDS' => [
                'type' => 'integer',
                'default' => 60,
                'description' => 'Time window for automated timing detection (seconds)',
                'category' => 'automated_timing',
                'min' => 1,
                'max' => 3600,
                'is_hard_cap' => false,
                'config_path' => 'security.automated_timing_window_seconds',
                'requires_restart' => false,
            ],

            // Real-Time Security Alerts
            'SECURITY_ALERTS_ENABLED' => [
                'type' => 'boolean',
                'default' => false,
                'description' => 'Enable real-time email alerts for critical security incidents',
                'category' => 'security_policies',
                'is_hard_cap' => false,
                'config_path' => 'security.alerts_enabled',
                'requires_restart' => false,
            ],
            'SECURITY_ALERT_RECIPIENTS' => [
                'type' => 'string',
                'default' => '',
                'description' => 'Comma-separated email addresses for security alerts',
                'category' => 'security_policies',
                'is_hard_cap' => false,
                'config_path' => 'security.alert_recipients',
                'requires_restart' => false,
            ],

            // Time-Based Anomaly Detection
            'TIME_BASED_ANOMALY_ENABLED' => [
                'type' => 'boolean',
                'default' => true,
                'description' => 'Enable time-based anomaly detection (unusual activity hours)',
                'category' => 'time_based_anomaly',
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'TIME_BASED_BUSINESS_HOURS_START' => [
                'type' => 'integer',
                'default' => 9,
                'description' => 'Business hours start (hour 0-23)',
                'category' => 'time_based_anomaly',
                'min' => 0,
                'max' => 23,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'TIME_BASED_BUSINESS_HOURS_END' => [
                'type' => 'integer',
                'default' => 17,
                'description' => 'Business hours end (hour 0-23)',
                'category' => 'time_based_anomaly',
                'min' => 0,
                'max' => 23,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'TIME_BASED_MIN_ACTIVITY_COUNT' => [
                'type' => 'integer',
                'default' => 10,
                'description' => 'Minimum activity count before pattern detection starts',
                'category' => 'time_based_anomaly',
                'min' => 1,
                'max' => 100,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
            'TIME_BASED_USUAL_HOUR_THRESHOLD' => [
                'type' => 'integer',
                'default' => 3,
                'description' => 'Minimum activity count per hour to be considered usual',
                'category' => 'time_based_anomaly',
                'min' => 1,
                'max' => 50,
                'is_hard_cap' => false,
                'config_path' => null,
                'requires_restart' => false,
            ],
        ];
    }

    /**
     * Validate a setting value against its expected type.
     *
     * @param string $key
     * @param mixed $value
     * @return array ['valid' => bool, 'error' => string|null, 'converted_value' => mixed]
     */
    public function validateSettingValue(string $key, mixed $value): array
    {
        $schema = $this->getPlatformSchema();

        if (!isset($schema[$key])) {
            return [
                'valid' => true,
                'error' => null,
                'converted_value' => $value,
                'type' => 'string',
            ];
        }

        $expectedType = $schema[$key]['type'];

        try {
            $convertedValue = match ($expectedType) {
                'integer' => $this->convertToInteger($value),
                'float' => $this->convertToFloat($value),
                'boolean' => $this->convertToBoolean($value),
                'string' => $this->convertToString($value),
                default => $value,
            };

            // Validate dependencies
            $dependencyValidation = $this->validateSettingDependencies($key, $convertedValue);
            if (!$dependencyValidation['valid']) {
                return [
                    'valid' => false,
                    'error' => $dependencyValidation['error'],
                    'converted_value' => null,
                    'type' => $expectedType,
                ];
            }

            return [
                'valid' => true,
                'error' => null,
                'converted_value' => $convertedValue,
                'type' => $expectedType,
            ];
        } catch (\InvalidArgumentException $e) {
            return [
                'valid' => false,
                'error' => $e->getMessage(),
                'converted_value' => null,
                'type' => $expectedType,
            ];
        }
    }

    /**
     * Convert value to integer.
     *
     * @param mixed $value
     * @return int
     * @throws \InvalidArgumentException
     */
    protected function convertToInteger(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        if (is_string($value) && is_numeric($value)) {
            return (int) $value;
        }

        throw new \InvalidArgumentException("Value must be an integer, got: " . gettype($value));
    }

    /**
     * Convert value to float.
     *
     * @param mixed $value
     * @return float
     * @throws \InvalidArgumentException
     */
    protected function convertToFloat(mixed $value): float
    {
        if (is_float($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        if (is_string($value) && is_numeric($value)) {
            return (float) $value;
        }

        throw new \InvalidArgumentException("Value must be a number, got: " . gettype($value));
    }

    /**
     * Convert value to boolean.
     *
     * @param mixed $value
     * @return bool
     * @throws \InvalidArgumentException
     */
    protected function convertToBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value !== 0;
        }

        if (is_string($value)) {
            $lower = strtolower($value);
            if (in_array($lower, ['true', '1', 'yes', 'on'])) {
                return true;
            }
            if (in_array($lower, ['false', '0', 'no', 'off'])) {
                return false;
            }
        }

        throw new \InvalidArgumentException("Value must be a boolean, got: " . gettype($value));
    }

    /**
     * Convert value to string.
     *
     * @param mixed $value
     * @return string
     */
    protected function convertToString(mixed $value): string
    {
        return (string) $value;
    }

    /**
     * Validate setting dependencies.
     *
     * @param string $key
     * @param mixed $value
     * @return array ['valid' => bool, 'error' => string|null]
     */
    protected function validateSettingDependencies(string $key, mixed $value): array
    {
        $dependencies = $this->getSettingDependencies();

        if (!isset($dependencies[$key])) {
            return ['valid' => true, 'error' => null];
        }

        foreach ($dependencies[$key] as $dependency) {
            $dependentKey = $dependency['key'];
            $condition = $dependency['condition'];
            $errorMessage = $dependency['error_message'];

            $dependentValue = $this->get($dependentKey);

            switch ($condition) {
                case 'requires_greater_than':
                    if ($value <= $dependentValue) {
                        return [
                            'valid' => false,
                            'error' => $errorMessage,
                        ];
                    }
                    break;

                case 'requires_less_than':
                    if ($value >= $dependentValue) {
                        return [
                            'valid' => false,
                            'error' => $errorMessage,
                        ];
                    }
                    break;
            }
        }

        return ['valid' => true, 'error' => null];
    }

    /**
     * Get setting dependency rules.
     *
     * @return array
     */
    protected function getSettingDependencies(): array
    {
        return [
            'IP_RATE_LIMIT_MAX_REQUESTS' => [
                [
                    'key' => 'IP_RATE_LIMIT_DECAY_MINUTES',
                    'condition' => 'requires_greater_than',
                    'error_message' => 'IP rate limit max requests must be greater than decay minutes',
                ],
            ],
            'ANOMALY_MAX_ACTIONS_PER_MINUTE' => [
                [
                    'key' => 'ANOMALY_PATTERN_WINDOW_MINUTES',
                    'condition' => 'requires_greater_than',
                    'error_message' => 'Anomaly max actions per minute must be greater than pattern window minutes',
                ],
            ],
            'CUSTOMER_BULK_DELETE_MAX_IDS' => [
                [
                    'key' => 'CUSTOMER_BULK_DELETE_SOFT_THRESHOLD',
                    'condition' => 'requires_less_than',
                    'error_message' => 'Bulk delete max IDs must be less than soft deletion threshold',
                ],
            ],
        ];
    }

    /**
     * Check if a setting key exists in the platform schema.
     *
     * @param string $key
     * @return bool
     */
    public function isValidSettingKey(string $key): bool
    {
        return isset($this->getPlatformSchema()[$key]);
    }

    /**
     * Bulk update platform settings.
     *
     * @param array $settings Array of ['key' => 'value'] pairs
     * @param int $userId
     * @return array Array of updated settings
     * @throws \Exception If any setting validation fails
     */
    public function bulkUpdatePlatformSettings(array $settings, int $userId): array
    {
        return DB::transaction(function () use ($settings, $userId) {
            $updatedSettings = [];
            $errors = [];

            foreach ($settings as $key => $value) {
                try {
                    // Validate setting key exists
                    if (!$this->isValidSettingKey($key)) {
                        throw new \Exception("Setting key '{$key}' does not exist in platform schema");
                    }

                    // Validate and convert value type
                    $validation = $this->validateSettingValue($key, $value);
                    if (!$validation['valid']) {
                        throw new \Exception($validation['error']);
                    }

                    $setting = $this->setPlatformSetting(
                        key: $key,
                        value: $validation['converted_value'],
                        userId: $userId,
                        isHardCap: false, // Bulk updates don't change hard cap status
                        description: null,
                    );

                    $updatedSettings[$key] = $setting;
                } catch (\Exception $e) {
                    $errors[$key] = $e->getMessage();
                }
            }

            if (!empty($errors)) {
                throw new \Exception('Bulk update failed for some settings: ' . json_encode($errors));
            }

            return $updatedSettings;
        });
    }

    /**
     * Bulk update tenant settings.
     *
     * @param int $tenantId
     * @param array $settings Array of ['key' => 'value'] pairs
     * @param int $userId
     * @return array Array of updated settings
     * @throws \Exception If any setting validation fails
     */
    public function bulkUpdateTenantSettings(int $tenantId, array $settings, int $userId): array
    {
        return DB::transaction(function () use ($tenantId, $settings, $userId) {
            $updatedSettings = [];
            $errors = [];

            foreach ($settings as $key => $value) {
                try {
                    // Validate setting key exists
                    if (!$this->isValidSettingKey($key)) {
                        throw new \Exception("Setting key '{$key}' does not exist in platform schema");
                    }

                    // Validate and convert value type
                    $validation = $this->validateSettingValue($key, $value);
                    if (!$validation['valid']) {
                        throw new \Exception($validation['error']);
                    }

                    $setting = $this->setTenantSetting(
                        key: $key,
                        tenantId: $tenantId,
                        value: $validation['converted_value'],
                        userId: $userId,
                        description: null,
                    );

                    $updatedSettings[$key] = $setting;
                } catch (\Exception $e) {
                    $errors[$key] = $e->getMessage();
                }
            }

            if (!empty($errors)) {
                throw new \Exception('Bulk update failed for some settings: ' . json_encode($errors));
            }

            return $updatedSettings;
        });
    }

    /**
     * Rollback a platform setting to a previous value from audit log.
     *
     * @param string $key
     * @param int $auditLogId
     * @param int $userId
     * @return Setting
     * @throws \Exception If audit log not found or rollback fails
     */
    public function rollbackPlatformSetting(string $key, int $auditLogId, int $userId): Setting
    {
        return DB::transaction(function () use ($key, $auditLogId, $userId) {
            // Find the audit log entry
            $auditLog = \App\Models\AuditLog::where('action', 'platform_setting_updated')
                ->where('auditable_id', $auditLogId)
                ->first();

            if (!$auditLog) {
                throw new \Exception("Audit log entry not found for ID: {$auditLogId}");
            }

            $oldValue = $auditLog->meta['old_value'] ?? null;

            if ($oldValue === null) {
                throw new \Exception("Cannot rollback: no previous value found in audit log");
            }

            // Restore the old value
            $setting = $this->setPlatformSetting(
                key: $key,
                value: $oldValue,
                userId: $userId,
                isHardCap: $auditLog->meta['is_hard_cap'] ?? false,
                description: "Rolled back from audit log ID: {$auditLogId}",
            );

            Log::info('Platform setting rolled back', [
                'key' => $key,
                'audit_log_id' => $auditLogId,
                'user_id' => $userId,
            ]);

            return $setting;
        });
    }

    /**
     * Rollback a tenant setting to a previous value from audit log.
     *
     * @param string $key
     * @param int $tenantId
     * @param int $auditLogId
     * @param int $userId
     * @return Setting
     * @throws \Exception If audit log not found or rollback fails
     */
    public function rollbackTenantSetting(string $key, int $tenantId, int $auditLogId, int $userId): Setting
    {
        return DB::transaction(function () use ($key, $tenantId, $auditLogId, $userId) {
            // Find the audit log entry
            $auditLog = \App\Models\AuditLog::where('action', 'tenant_setting_updated')
                ->where('auditable_id', $auditLogId)
                ->first();

            if (!$auditLog) {
                throw new \Exception("Audit log entry not found for ID: {$auditLogId}");
            }

            $oldValue = $auditLog->meta['old_value'] ?? null;

            if ($oldValue === null) {
                throw new \Exception("Cannot rollback: no previous value found in audit log");
            }

            // Restore the old value
            $setting = $this->setTenantSetting(
                key: $key,
                tenantId: $tenantId,
                value: $oldValue,
                userId: $userId,
                description: "Rolled back from audit log ID: {$auditLogId}",
            );

            Log::info('Tenant setting rolled back', [
                'key' => $key,
                'tenant_id' => $tenantId,
                'audit_log_id' => $auditLogId,
                'user_id' => $userId,
            ]);

            return $setting;
        });
    }

    /**
     * Get all hard cap setting keys.
     *
     * @return array
     */
    public function getHardCapKeys(): array
    {
        $metadata = $this->getPlatformMetadata();
        return array_keys(array_filter($metadata, function ($setting) {
            return $setting['is_hard_cap'] ?? false;
        }));
    }

    /**
     * Get setting categories and their organization.
     *
     * @return array
     */
    public function getSettingCategories(): array
    {
        $metadata = $this->getPlatformMetadata();
        $categories = [];

        foreach ($metadata as $key => $setting) {
            $category = $setting['category'] ?? 'other';
            if (!isset($categories[$category])) {
                $categories[$category] = [];
            }
            $categories[$category][] = $key;
        }

        return $categories;
    }

    /**
     * Check if a tenant has a specific setting override.
     *
     * @param string $key
     * @param int $tenantId
     * @return bool
     */
    public function hasTenantOverride(string $key, int $tenantId): bool
    {
        return Setting::where('key', $key)
            ->where('tenant_id', $tenantId)
            ->exists();
    }
}
