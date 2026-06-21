<?php

namespace App\Services;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RuleBasedAnomalyDetectionService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly SettingsService $settingsService,
    ) {}

    /**
     * Detect anomalies using rule-based logic (no ML required).
     *
     * @param Request $request
     * @param string $actionType
     * @param int|null $tenantId
     * @return array ['is_anomalous' => bool, 'reason' => string|null, 'severity' => string|null]
     */
    public function detectAnomaly(Request $request, string $actionType, ?int $tenantId = null): array
    {
        $userId = $request->user()?->id ?? 'guest';
        $ip = $request->ip();

        // Rule 1: Velocity check (requests per second)
        if ($this->checkVelocityAnomaly($userId, $ip, $actionType, $tenantId)) {
            $this->recordAnomaly($request, 'velocity_anomaly', 'warning', $actionType);
            return [
                'is_anomalous' => true,
                'reason' => 'velocity_anomaly',
                'severity' => 'warning',
            ];
        }

        // Rule 2: Geographic anomaly (if user suddenly changes location)
        if ($this->checkGeographicAnomaly($userId, $ip, $tenantId)) {
            $this->recordAnomaly($request, 'geographic_anomaly', 'warning', $actionType);
            return [
                'is_anomalous' => true,
                'reason' => 'geographic_anomaly',
                'severity' => 'warning',
            ];
        }

        // Rule 3: Time-based anomaly (unusual activity hours)
        if ($this->checkTimeBasedAnomaly($userId, $actionType, $tenantId)) {
            $this->recordAnomaly($request, 'time_based_anomaly', 'warning', $actionType);
            return [
                'is_anomalous' => true,
                'reason' => 'time_based_anomaly',
                'severity' => 'warning',
            ];
        }

        // Rule 4: Pattern anomaly (repeated identical requests)
        if ($this->checkPatternAnomaly($userId, $ip, $actionType, $tenantId)) {
            $this->recordAnomaly($request, 'pattern_anomaly', 'critical', $actionType);
            return [
                'is_anomalous' => true,
                'reason' => 'pattern_anomaly',
                'severity' => 'critical',
            ];
        }

        // Rule 5: User behavior anomaly (deviation from normal patterns)
        if ($this->checkBehaviorAnomaly($userId, $actionType, $tenantId)) {
            $this->recordAnomaly($request, 'behavior_anomaly', 'warning', $actionType);
            return [
                'is_anomalous' => true,
                'reason' => 'behavior_anomaly',
                'severity' => 'warning',
            ];
        }

        return [
            'is_anomalous' => false,
            'reason' => null,
            'severity' => null,
        ];
    }

    /**
     * Check for velocity anomalies (too many requests in short time).
     * Uses cache-only for high-frequency counter tracking.
     */
    protected function checkVelocityAnomaly(string $userId, string $ip, string $actionType, ?int $tenantId = null): bool
    {
        $cacheKey = "velocity:{$userId}:{$ip}:{$actionType}";
        $windowSeconds = 10;
        $threshold = (int) $this->settingsService->get('VELOCITY_THRESHOLD', $tenantId, 20);

        // Use cache-only for high-frequency tracking
        $requestCount = (int) Cache::get($cacheKey, 0);

        if ($requestCount >= $threshold) {
            Log::warning('Velocity anomaly detected', [
                'user_id' => $userId,
                'ip' => $ip,
                'action_type' => $actionType,
                'request_count' => $requestCount,
                'threshold' => $threshold,
            ]);
            return true;
        }

        // Increment cache counter
        if ($requestCount === 0) {
            Cache::put($cacheKey, 1, $windowSeconds + 1);
        } else {
            Cache::increment($cacheKey);
        }

        return false;
    }

    /**
     * Check for geographic anomalies (sudden location changes).
     * Uses cache-only for IP tracking.
     */
    protected function checkGeographicAnomaly(string $userId, string $ip, ?int $tenantId = null): bool
    {
        if ($userId === 'guest') {
            return false;
        }

        $geoEnabled = $this->settingsService->get('GEOGRAPHIC_ANOMALY_ENABLED', $tenantId, true);
        if (!$geoEnabled) {
            return false;
        }

        $cacheKey = "geo:{$userId}";
        $previousIps = Cache::get($cacheKey, []);

        if (!empty($previousIps)) {
            $lastIp = end($previousIps);
            if ($this->isDifferentClassA($lastIp, $ip)) {
                $previousIps[] = $ip;
                Cache::put($cacheKey, array_slice($previousIps, -10), 3600);

                Log::warning('Geographic anomaly detected', [
                    'user_id' => $userId,
                    'previous_ip' => $lastIp,
                    'current_ip' => $ip,
                ]);
                return true;
            }
        }

        $previousIps[] = $ip;
        Cache::put($cacheKey, array_slice($previousIps, -10), 3600);

        return false;
    }

    /**
     * Check if two IPs are in different Class A networks (first octet).
     * This is more lenient than Class B to reduce false positives.
     */
    protected function isDifferentClassA(string $ip1, string $ip2): bool
    {
        $parts1 = explode('.', $ip1);
        $parts2 = explode('.', $ip2);

        // Check first octet only (Class A network)
        return $parts1[0] !== $parts2[0];
    }

    /**
     * Check for time-based anomalies (unusual activity hours).
     * Uses cache-only for activity pattern tracking.
     */
    protected function checkTimeBasedAnomaly(string $userId, string $actionType, ?int $tenantId = null): bool
    {
        if ($userId === 'guest') {
            return false;
        }

        $cacheKey = "time_pattern:{$userId}:{$actionType}";
        $currentHour = now()->hour;
        $activityHours = Cache::get($cacheKey, []);

        // Get configurable settings
        $timeBasedEnabled = $this->settingsService->get('TIME_BASED_ANOMALY_ENABLED', $tenantId, true);
        $businessHoursStart = $this->settingsService->get('TIME_BASED_BUSINESS_HOURS_START', $tenantId, 9);
        $businessHoursEnd = $this->settingsService->get('TIME_BASED_BUSINESS_HOURS_END', $tenantId, 17);
        $minActivityCount = $this->settingsService->get('TIME_BASED_MIN_ACTIVITY_COUNT', $tenantId, 10);
        $usualHourThreshold = $this->settingsService->get('TIME_BASED_USUAL_HOUR_THRESHOLD', $tenantId, 3);

        // Still track activity hours even if detection is disabled
        $activityHours[] = $currentHour;
        Cache::put($cacheKey, array_slice($activityHours, -100), 7 * 24 * 60 * 60);

        if (!$timeBasedEnabled) {
            return false;
        }

        if (count($activityHours) >= $minActivityCount) {
            $hourCounts = array_count_values($activityHours);
            $usualHours = array_keys(array_filter($hourCounts, fn($count) => $count >= $usualHourThreshold));

            if (!in_array($currentHour, $usualHours) && !($currentHour >= $businessHoursStart && $currentHour <= $businessHoursEnd)) {
                Log::warning('Time-based anomaly detected', [
                    'user_id' => $userId,
                    'action_type' => $actionType,
                    'current_hour' => $currentHour,
                    'usual_hours' => $usualHours,
                    'business_hours' => "{$businessHoursStart}-{$businessHoursEnd}",
                ]);
                return true;
            }
        }

        return false;
    }

    /**
     * Check for pattern anomalies (repeated identical requests).
     * Uses cache-only for request pattern tracking.
     */
    protected function checkPatternAnomaly(string $userId, string $ip, string $actionType, ?int $tenantId = null): bool
    {
        $cacheKey = "pattern:{$userId}:{$ip}:{$actionType}";
        $currentRequest = request()->fullUrl();
        $recentRequests = Cache::get($cacheKey, []);

        // Filter requests within the last 60 seconds
        $recentRequests = array_filter($recentRequests, function ($request) {
            return now()->subSeconds(60)->lte(now()->createFromTimestamp($request['timestamp']));
        });

        $identicalCount = 0;
        foreach ($recentRequests as $request) {
            if ($request['url'] === $currentRequest) {
                $identicalCount++;
            }
        }

        $threshold = (int) $this->settingsService->get('PATTERN_ANOMALY_THRESHOLD', $tenantId, 10);
        if ($identicalCount >= $threshold) {
            Log::warning('Pattern anomaly detected', [
                'user_id' => $userId,
                'ip' => $ip,
                'action_type' => $actionType,
                'identical_count' => $identicalCount,
                'url' => $currentRequest,
            ]);
            return true;
        }

        // Add current request to cache
        $recentRequests[] = ['url' => $currentRequest, 'timestamp' => now()->timestamp];
        Cache::put($cacheKey, array_values($recentRequests), 61);

        return false;
    }

    /**
     * Check for behavior anomalies (deviation from normal patterns).
     * Uses cache-only for behavior pattern tracking.
     */
    protected function checkBehaviorAnomaly(string $userId, string $actionType, ?int $tenantId = null): bool
    {
        if ($userId === 'guest') {
            return false;
        }

        $cacheKey = "behavior:{$userId}:{$actionType}";
        $currentEndpoint = request()->route()?->getName() ?? request()->path();
        $behaviorData = Cache::get($cacheKey, [
            'total_actions' => 0,
            'unique_endpoints' => [],
        ]);

        $behaviorData['total_actions']++;
        $behaviorData['unique_endpoints'][$currentEndpoint] = ($behaviorData['unique_endpoints'][$currentEndpoint] ?? 0) + 1;

        $uniqueEndpointCount = count($behaviorData['unique_endpoints']);
        $totalActions = $behaviorData['total_actions'];

        if ($totalActions >= 50 && $uniqueEndpointCount >= 20) {
            Log::warning('Behavior anomaly detected', [
                'user_id' => $userId,
                'action_type' => $actionType,
                'total_actions' => $totalActions,
                'unique_endpoints' => $uniqueEndpointCount,
            ]);
            return true;
        }

        Cache::put($cacheKey, $behaviorData, 3600);

        return false;
    }

    /**
     * Record an anomaly for audit purposes (database-backed).
     */
    public function recordAnomaly(Request $request, string $reason, string $severity, string $actionType): void
    {
        $this->auditService->record([
            'user_id' => $request->user()?->id,
            'action' => 'rule_based_anomaly_detected',
            'severity' => $severity,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'anomaly_reason' => $reason,
                'action_type' => $actionType,
                'url' => $request->fullUrl(),
                'method' => $request->method(),
            ],
        ]);
    }
}
