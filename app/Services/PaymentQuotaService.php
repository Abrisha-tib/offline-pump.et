<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Cache;

/**
 * Payment Quota Service
 *
 * Tracks the number of payments created by a specific user_id
 * within a rolling 24-hour window to prevent mass submission of fake payments
 * by authorized users (Business Logic Abuse).
 *
 * Also enforces tenant-level quotas to prevent distributed attacks across
 * multiple compromised accounts within the same tenant.
 *
 * Now uses hierarchical settings system for quota configuration.
 */
class PaymentQuotaService
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {}

    /**
     * Check if a user has exceeded their daily payment quota.
     *
     * @param int $userId
     * @param int|null $tenantId
     * @param int $additionalPayments Number of payments being attempted
     * @return array ['allowed' => bool, 'current' => int, 'quota' => int, 'remaining' => int, 'reason' => string]
     */
    public function checkQuota(int $userId, ?int $tenantId, int $additionalPayments = 1): array
    {
        // Check user-level quota from hierarchical settings
        $userQuota = (int) $this->settingsService->get('PAYMENT_DAILY_QUOTA', $tenantId, 50);
        $userCurrent = $this->getPaymentCount($userId);
        $userRemaining = $userQuota - $userCurrent;
        $userAllowed = ($userCurrent + $additionalPayments) <= $userQuota;

        // Check tenant-level quota (if tenant is provided and quota is enabled)
        $tenantAllowed = true;
        $tenantCurrent = 0;
        $tenantQuota = 0;
        $tenantRemaining = 0;

        if ($tenantId) {
            $tenantQuota = (int) $this->settingsService->get('PAYMENT_DAILY_QUOTA_TENANT', $tenantId, 500);
            if ($tenantQuota > 0) {
                $tenantCurrent = $this->getTenantPaymentCount($tenantId);
                $tenantRemaining = $tenantQuota - $tenantCurrent;
                $tenantAllowed = ($tenantCurrent + $additionalPayments) <= $tenantQuota;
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
            'attempted' => $additionalPayments,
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
     * Get the number of payments created by a user in the last 24 hours.
     *
     * @param int $userId
     * @return int
     */
    public function getPaymentCount(int $userId): int
    {
        $cacheKey = "payment_quota:{$userId}";

        // Use cache with 1-minute TTL to avoid excessive database queries
        return Cache::remember($cacheKey, 60, function () use ($userId) {
            // Count payments created by this user in the last 24 hours
            return Payment::where('created_by', $userId)
                ->where('created_at', '>=', now()->subHours(24))
                ->count();
        });
    }

    /**
     * Get the number of payments created by a tenant in the last 24 hours.
     *
     * @param int $tenantId
     * @return int
     */
    public function getTenantPaymentCount(int $tenantId): int
    {
        $cacheKey = "payment_quota_tenant:{$tenantId}";

        // Use cache with 1-minute TTL to avoid excessive database queries
        return Cache::remember($cacheKey, 60, function () use ($tenantId) {
            // Count payments created by this tenant in the last 24 hours
            return Payment::where('biller_id', $tenantId)
                ->where('created_at', '>=', now()->subHours(24))
                ->count();
        });
    }

    /**
     * Record a payment creation for quota tracking.
     *
     * @param int $userId
     * @param int|null $tenantId
     * @param int $count Number of payments to record
     * @return void
     */
    public function recordPayment(int $userId, ?int $tenantId, int $count = 1): void
    {
        // Clear the cache so the next check will query the database
        $cacheKey = "payment_quota:{$userId}";
        Cache::forget($cacheKey);

        if ($tenantId) {
            $tenantCacheKey = "payment_quota_tenant:{$tenantId}";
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
        $quota = (int) $this->settingsService->get('PAYMENT_DAILY_QUOTA', $tenantId, 50);
        $current = $this->getPaymentCount($userId);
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
            $tenantQuota = (int) $this->settingsService->get('PAYMENT_DAILY_QUOTA_TENANT', $tenantId, 500);
            if ($tenantQuota > 0) {
                $tenantCurrent = $this->getTenantPaymentCount($tenantId);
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
