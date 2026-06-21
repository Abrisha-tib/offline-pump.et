<?php

namespace App\Services;

use App\Models\Bill;
use Illuminate\Support\Facades\Cache;

/**
 * Bill Quota Service
 *
 * Tracks the number of bills created/voided by a specific user_id
 * within a rolling 24-hour window to prevent mass bill manipulation
 * by authorized users (Business Logic Abuse).
 *
 * Also enforces tenant-level quotas to prevent distributed attacks across
 * multiple compromised accounts within the same tenant.
 *
 * Now uses hierarchical settings system for quota configuration.
 */
class BillQuotaService
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {}

    /**
     * Check if a user has exceeded their daily bill quota.
     *
     * @param int $userId
     * @param int|null $tenantId
     * @param int $additionalBills Number of bills being attempted
     * @return array ['allowed' => bool, 'current' => int, 'quota' => int, 'remaining' => int, 'reason' => string]
     */
    public function checkQuota(int $userId, ?int $tenantId, int $additionalBills = 1): array
    {
        // Check user-level quota from hierarchical settings
        $userQuota = (int) $this->settingsService->get('BILL_DAILY_QUOTA', $tenantId, 30);
        $userCurrent = $this->getBillCount($userId);
        $userRemaining = $userQuota - $userCurrent;
        $userAllowed = ($userCurrent + $additionalBills) <= $userQuota;

        // Check tenant-level quota (if tenant is provided and quota is enabled)
        $tenantAllowed = true;
        $tenantCurrent = 0;
        $tenantQuota = 0;
        $tenantRemaining = 0;

        if ($tenantId) {
            $tenantQuota = (int) $this->settingsService->get('BILL_DAILY_QUOTA_TENANT', $tenantId, 300);
            if ($tenantQuota > 0) {
                $tenantCurrent = $this->getTenantBillCount($tenantId);
                $tenantRemaining = $tenantQuota - $tenantCurrent;
                $tenantAllowed = ($tenantCurrent + $additionalBills) <= $tenantQuota;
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
            'attempted' => $additionalBills,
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
     * Get the number of bills created/voided by a user in the last 24 hours.
     *
     * @param int $userId
     * @return int
     */
    public function getBillCount(int $userId): int
    {
        $cacheKey = "bill_quota:{$userId}";

        // Use cache with 1-minute TTL to avoid excessive database queries
        return Cache::remember($cacheKey, 60, function () use ($userId) {
            // Count bills created or voided by this user in the last 24 hours
            return Bill::where('issued_by', $userId)
                ->orWhere('voided_by', $userId)
                ->where(function ($query) {
                    $query->where('created_at', '>=', now()->subHours(24))
                        ->orWhere('voided_at', '>=', now()->subHours(24));
                })
                ->count();
        });
    }

    /**
     * Get the number of bills created/voided by a tenant in the last 24 hours.
     *
     * @param int $tenantId
     * @return int
     */
    public function getTenantBillCount(int $tenantId): int
    {
        $cacheKey = "bill_quota_tenant:{$tenantId}";

        // Use cache with 1-minute TTL to avoid excessive database queries
        return Cache::remember($cacheKey, 60, function () use ($tenantId) {
            // Count bills created or voided by this tenant in the last 24 hours
            return Bill::whereHas('customer', function ($query) use ($tenantId) {
                $query->where('biller_id', $tenantId);
            })
                ->where(function ($query) {
                    $query->where('created_at', '>=', now()->subHours(24))
                        ->orWhere('voided_at', '>=', now()->subHours(24));
                })
                ->count();
        });
    }

    /**
     * Record a bill creation/void for quota tracking.
     *
     * @param int $userId
     * @param int|null $tenantId
     * @param int $count Number of bills to record
     * @return void
     */
    public function recordBill(int $userId, ?int $tenantId, int $count = 1): void
    {
        // Clear the cache so the next check will query the database
        $cacheKey = "bill_quota:{$userId}";
        Cache::forget($cacheKey);

        if ($tenantId) {
            $tenantCacheKey = "bill_quota_tenant:{$tenantId}";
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
        $quota = (int) $this->settingsService->get('BILL_DAILY_QUOTA', $tenantId, 30);
        $current = $this->getBillCount($userId);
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
            $tenantQuota = (int) $this->settingsService->get('BILL_DAILY_QUOTA_TENANT', $tenantId, 300);
            if ($tenantQuota > 0) {
                $tenantCurrent = $this->getTenantBillCount($tenantId);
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
