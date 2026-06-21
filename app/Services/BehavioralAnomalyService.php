<?php

namespace App\Services;

use App\Services\AuditService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Behavioral Anomaly Detection Service
 *
 * Detects suspicious behavior patterns such as multiple accounts
 * acting similarly from the same IP, which could indicate a
 * distributed attack across compromised accounts.
 *
 * Now uses hierarchical settings system for configuration.
 */
class BehavioralAnomalyService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly SettingsService $settingsService,
    ) {}

    /**
     * Check if the current action should be flagged as anomalous.
     *
     * @param string $ip
     * @param int $userId
     * @param string $action
     * @param int|null $tenantId
     * @return array ['flagged' => bool, 'reason' => string|null, 'details' => array]
     */
    public function checkAnomaly(string $ip, int $userId, string $action, ?int $tenantId = null): array
    {
        $maxAccountsPerIp = (int) $this->settingsService->get('ANOMALY_MAX_ACCOUNTS_PER_IP', $tenantId, 5);
        $maxActionsPerMinute = (int) $this->settingsService->get('ANOMALY_MAX_ACTIONS_PER_MINUTE', $tenantId, 30);
        $patternWindowMinutes = (int) $this->settingsService->get('ANOMALY_PATTERN_WINDOW_MINUTES', $tenantId, 5);

        // Check 1: Multiple accounts from same IP
        $accountsFromIp = $this->countUniqueAccountsFromIp($ip, $patternWindowMinutes);
        if ($accountsFromIp > $maxAccountsPerIp) {
            $this->flagAnomaly($ip, $userId, $action, 'multiple_accounts_same_ip', [
                'accounts_count' => $accountsFromIp,
                'threshold' => $maxAccountsPerIp,
                'window_minutes' => $patternWindowMinutes,
            ]);

            return [
                'flagged' => true,
                'reason' => 'multiple_accounts_same_ip',
                'details' => [
                    'accounts_count' => $accountsFromIp,
                    'threshold' => $maxAccountsPerIp,
                ],
            ];
        }

        // Check 2: High action frequency from same IP
        $actionsFromIp = $this->countActionsFromIp($ip, $patternWindowMinutes);
        if ($actionsFromIp > $maxActionsPerMinute) {
            $this->flagAnomaly($ip, $userId, $action, 'high_action_frequency', [
                'actions_count' => $actionsFromIp,
                'threshold' => $maxActionsPerMinute,
                'window_minutes' => $patternWindowMinutes,
            ]);

            return [
                'flagged' => true,
                'reason' => 'high_action_frequency',
                'details' => [
                    'actions_count' => $actionsFromIp,
                    'threshold' => $maxActionsPerMinute,
                ],
            ];
        }

        // Check 3: Similar actions across multiple accounts (distributed attack pattern)
        if ($this->detectDistributedAttackPattern($ip, $action, $patternWindowMinutes)) {
            $this->flagAnomaly($ip, $userId, $action, 'distributed_attack_pattern', [
                'action' => $action,
                'window_minutes' => $patternWindowMinutes,
            ]);

            return [
                'flagged' => true,
                'reason' => 'distributed_attack_pattern',
                'details' => [
                    'action' => $action,
                ],
            ];
        }

        return [
            'flagged' => false,
            'reason' => null,
            'details' => [],
        ];
    }

    /**
     * Count unique user_ids that have performed actions from this IP.
     *
     * @param string $ip
     * @param int $minutes
     * @return int
     */
    protected function countUniqueAccountsFromIp(string $ip, int $minutes): int
    {
        $cacheKey = "anomaly_accounts_ip:{$ip}:{$minutes}";

        return Cache::remember($cacheKey, 60, function () use ($ip, $minutes) {
            return DB::table('audit_logs')
                ->where('ip', $ip)
                ->where('created_at', '>=', now()->subMinutes($minutes))
                ->distinct()
                ->count('user_id');
        });
    }

    /**
     * Count total actions performed from this IP.
     *
     * @param string $ip
     * @param int $minutes
     * @return int
     */
    protected function countActionsFromIp(string $ip, int $minutes): int
    {
        $cacheKey = "anomaly_actions_ip:{$ip}:{$minutes}";

        return Cache::remember($cacheKey, 60, function () use ($ip, $minutes) {
            return DB::table('audit_logs')
                ->where('ip', $ip)
                ->where('created_at', '>=', now()->subMinutes($minutes))
                ->count();
        });
    }

    /**
     * Detect if multiple accounts are performing the same action from the same IP.
     *
     * @param string $ip
     * @param string $action
     * @param int $minutes
     * @return bool
     */
    protected function detectDistributedAttackPattern(string $ip, string $action, int $minutes): bool
    {
        $cacheKey = "anomaly_distributed:{$ip}:{$action}:{$minutes}";

        return Cache::remember($cacheKey, 60, function () use ($ip, $action, $minutes) {
            $result = DB::table('audit_logs')
                ->select('user_id', DB::raw('COUNT(*) as action_count'))
                ->where('ip', $ip)
                ->where('action', $action)
                ->where('created_at', '>=', now()->subMinutes($minutes))
                ->groupBy('user_id')
                ->having('action_count', '>=', 5)
                ->get();

            // If 3 or more accounts performed the same action 5+ times, flag as distributed attack
            return $result->count() >= 3;
        });
    }

    /**
     * Flag an anomaly in the audit log.
     *
     * @param string $ip
     * @param int $userId
     * @param string $action
     * @param string $anomalyType
     * @param array $details
     * @return void
     */
    protected function flagAnomaly(string $ip, int $userId, string $action, string $anomalyType, array $details): void
    {
        $this->auditService->record([
            'user_id' => $userId,
            'action' => "anomaly.{$anomalyType}",
            'severity' => 'critical',
            'auditable_type' => null,
            'auditable_id' => null,
            'ip' => $ip,
            'user_agent' => request()->userAgent(),
            'meta' => array_merge([
                'original_action' => $action,
                'anomaly_type' => $anomalyType,
            ], $details),
        ]);
    }

    /**
     * Get anomaly statistics for an IP.
     *
     * @param string $ip
     * @param int|null $tenantId
     * @return array
     */
    public function getIpAnomalyStats(string $ip, ?int $tenantId = null): array
    {
        $patternWindowMinutes = (int) $this->settingsService->get('ANOMALY_PATTERN_WINDOW_MINUTES', $tenantId, 5);

        return [
            'unique_accounts' => $this->countUniqueAccountsFromIp($ip, $patternWindowMinutes),
            'total_actions' => $this->countActionsFromIp($ip, $patternWindowMinutes),
            'window_minutes' => $patternWindowMinutes,
        ];
    }
}
