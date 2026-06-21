<?php

namespace App\Services;

use App\Models\MeterReading;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Meter Reading Quota Service
 *
 * Tracks the number of meter readings submitted by a specific user_id
 * within a rolling 24-hour window to prevent mass submission of fake readings
 * (meter spoofing) by authorized users (Business Logic Abuse).
 *
 * Also enforces tenant-level quotas to prevent distributed attacks across
 * multiple compromised accounts within the same tenant.
 *
 * Now uses hierarchical settings system for quota configuration.
 */
class MeterReadingQuotaService
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {}

    /**
     * Check if a user has exceeded their daily reading quota.
     *
     * @param int $userId
     * @param int|null $tenantId
     * @param int $additionalReadings Number of readings being attempted
     * @return array ['allowed' => bool, 'current' => int, 'quota' => int, 'remaining' => int, 'reason' => string]
     */
    public function checkQuota(int $userId, ?int $tenantId, int $additionalReadings = 1): array
    {
        // Check user-level quota from hierarchical settings
        $userQuota = (int) $this->settingsService->get('METER_READING_DAILY_QUOTA', $tenantId, 100);
        $userCurrent = $this->getReadingCount($userId);
        $userRemaining = $userQuota - $userCurrent;
        $userAllowed = ($userCurrent + $additionalReadings) <= $userQuota;

        // Check tenant-level quota (if tenant is provided and quota is enabled)
        $tenantAllowed = true;
        $tenantCurrent = 0;
        $tenantQuota = 0;
        $tenantRemaining = 0;

        if ($tenantId) {
            $tenantQuota = (int) $this->settingsService->get('METER_READING_DAILY_QUOTA_TENANT', $tenantId, 1000);
            if ($tenantQuota > 0) {
                $tenantCurrent = $this->getTenantReadingCount($tenantId);
                $tenantRemaining = $tenantQuota - $tenantCurrent;
                $tenantAllowed = ($tenantCurrent + $additionalReadings) <= $tenantQuota;
            }
        }

        // Determine overall allowance and reason
        $allowed = $userAllowed && $tenantAllowed;
        $reason = null;

        if (!$userAllowed) {
            $reason = 'user_quota_exceeded';
        } elseif (!$tenantAllowed) {
            $reason = 'tenant_quota_exceeded';
        }

        return [
            'allowed' => $allowed,
            'current' => $userCurrent,
            'quota' => $userQuota,
            'remaining' => $userRemaining,
            'attempted' => $additionalReadings,
            'reason' => $reason,
            'tenant' => [
                'current' => $tenantCurrent,
                'quota' => $tenantQuota,
                'remaining' => $tenantRemaining,
                'allowed' => $tenantAllowed,
            ],
        ];
    }

    /**
     * Get the number of meter readings submitted by a user in the last 24 hours.
     *
     * @param int $userId
     * @return int
     */
    public function getReadingCount(int $userId): int
    {
        $cacheKey = "reading_quota:{$userId}";

        // Use cache with 1-minute TTL to avoid excessive database queries
        return Cache::remember($cacheKey, 60, function () use ($userId) {
            // Count readings submitted by this user in the last 24 hours
            return MeterReading::where('read_by', $userId)
                ->where('created_at', '>=', now()->subHours(24))
                ->count();
        });
    }

    /**
     * Get the number of meter readings submitted by a tenant in the last 24 hours.
     *
     * @param int $tenantId
     * @return int
     */
    public function getTenantReadingCount(int $tenantId): int
    {
        $cacheKey = "reading_quota_tenant:{$tenantId}";

        // Use cache with 1-minute TTL to avoid excessive database queries
        return Cache::remember($cacheKey, 60, function () use ($tenantId) {
            // Count readings submitted by this tenant in the last 24 hours
            return MeterReading::whereHas('customer', function ($query) use ($tenantId) {
                $query->where('biller_id', $tenantId);
            })
                ->where('created_at', '>=', now()->subHours(24))
                ->count();
        });
    }

    /**
     * Record a reading submission for quota tracking.
     *
     * @param int $userId
     * @param int|null $tenantId
     * @param int $count Number of readings to record
     * @return void
     */
    public function recordReading(int $userId, ?int $tenantId, int $count = 1): void
    {
        // Clear the cache so the next check will query the database
        $cacheKey = "reading_quota:{$userId}";
        Cache::forget($cacheKey);

        if ($tenantId) {
            $tenantCacheKey = "reading_quota_tenant:{$tenantId}";
            Cache::forget($tenantCacheKey);
        }
    }

    /**
     * Get quota usage statistics for a user.
     *
     * @param int $userId
     * @param int|null $tenantId
     * @return array
     */
    public function getQuotaStats(int $userId, ?int $tenantId = null): array
    {
        $quota = (int) $this->settingsService->get('METER_READING_DAILY_QUOTA', $tenantId, 100);
        $current = $this->getReadingCount($userId);
        $remaining = max(0, $quota - $current);
        $percentage = $quota > 0 ? round(($current / $quota) * 100, 2) : 0;

        $stats = [
            'user' => [
                'quota' => $quota,
                'current' => $current,
                'remaining' => $remaining,
                'percentage' => $percentage,
            ],
            'tenant' => null,
        ];

        if ($tenantId) {
            $tenantQuota = (int) $this->settingsService->get('METER_READING_DAILY_QUOTA_TENANT', $tenantId, 1000);
            if ($tenantQuota > 0) {
                $tenantCurrent = $this->getTenantReadingCount($tenantId);
                $tenantRemaining = max(0, $tenantQuota - $tenantCurrent);
                $tenantPercentage = $tenantQuota > 0 ? round(($tenantCurrent / $tenantQuota) * 100, 2) : 0;

                $stats['tenant'] = [
                    'quota' => $tenantQuota,
                    'current' => $tenantCurrent,
                    'remaining' => $tenantRemaining,
                    'percentage' => $tenantPercentage,
                ];
            }
        }

        $stats['reset_at'] = now()->addHours(24)->toIso8601String();

        return $stats;
    }
}
