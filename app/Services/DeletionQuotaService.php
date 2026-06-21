<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Deletion Quota Service
 *
 * Tracks the number of customer records deleted by a specific user_id
 * within a rolling 24-hour window to prevent mass data destruction
 * by authorized users (Business Logic Abuse).
 *
 * Now uses hierarchical settings system for quota configuration.
 */
class DeletionQuotaService
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {}

    /**
     * Check if a user has exceeded their daily deletion quota.
     *
     * @param int $userId
     * @param int|null $tenantId
     * @param int $additionalDeletions Number of deletions being attempted
     * @return array ['allowed' => bool, 'current' => int, 'quota' => int, 'remaining' => int]
     */
    public function checkQuota(int $userId, ?int $tenantId = null, int $additionalDeletions = 1): array
    {
        $quota = (int) $this->settingsService->get('CUSTOMERS_DAILY_DELETION_QUOTA', $tenantId, 50);
        $current = $this->getDeletionCount($userId);
        $remaining = $quota - $current;
        $allowed = ($current + $additionalDeletions) <= $quota;

        return [
            'allowed' => $allowed,
            'current' => $current,
            'quota' => $quota,
            'remaining' => $remaining,
            'attempted' => $additionalDeletions,
        ];
    }

    /**
     * Get the number of customers deleted by a user in the last 24 hours.
     *
     * @param int $userId
     * @return int
     */
    public function getDeletionCount(int $userId): int
    {
        $cacheKey = "deletion_quota:{$userId}";

        // Use cache with 1-minute TTL to avoid excessive database queries
        return Cache::remember($cacheKey, 60, function () use ($userId) {
            // Count customers deleted by this user in the last 24 hours
            // We check the audit logs since that's where deletion events are recorded
            return DB::table('audit_logs')
                ->where('user_id', $userId)
                ->where('action', 'customer.deleted')
                ->where('created_at', '>=', now()->subHours(24))
                ->count();
        });
    }

    /**
     * Record a deletion for quota tracking.
     *
     * @param int $userId
     * @param int $count Number of deletions to record
     * @return void
     */
    public function recordDeletion(int $userId, int $count = 1): void
    {
        // Clear the cache so the next check will query the database
        $cacheKey = "deletion_quota:{$userId}";
        Cache::forget($cacheKey);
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
        $quota = (int) $this->settingsService->get('CUSTOMERS_DAILY_DELETION_QUOTA', $tenantId, 50);
        $current = $this->getDeletionCount($userId);
        $remaining = max(0, $quota - $current);
        $percentage = $quota > 0 ? round(($current / $quota) * 100, 2) : 0;

        return [
            'quota' => $quota,
            'current' => $current,
            'remaining' => $remaining,
            'percentage' => $percentage,
            'reset_at' => now()->addHours(24)->toIso8601String(),
        ];
    }
}
