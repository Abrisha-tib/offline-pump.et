<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

/**
 * IP Reputation Service
 *
 * Checks IP addresses against trusted/blocked lists and tracks
 * violations to build a dynamic reputation score.
 *
 * Now uses hierarchical settings system for configuration.
 */
class IpReputationService
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {}

    /**
     * Check if an IP is allowed based on reputation.
     *
     * @param string $ip
     * @param int|null $tenantId
     * @return array ['allowed' => bool, 'reason' => string|null, 'score' => int]
     */
    public function checkIp(string $ip, ?int $tenantId = null): array
    {
        if (!$this->settingsService->get('IP_REPUTATION_ENABLED', $tenantId, false)) {
            return ['allowed' => true, 'reason' => null, 'score' => 100];
        }

        // Check 1: Is IP in blocked list?
        if ($this->isIpBlocked($ip, $tenantId)) {
            return [
                'allowed' => false,
                'reason' => 'ip_in_blocked_list',
                'score' => 0,
            ];
        }

        // Check 2: Is IP in trusted list?
        if ($this->isIpTrusted($ip, $tenantId)) {
            return [
                'allowed' => true,
                'reason' => 'ip_in_trusted_list',
                'score' => 100,
            ];
        }

        // Check 3: AbuseIPDB reputation (if enabled)
        if ($this->settingsService->get('ABUSEIPDB_ENABLED', $tenantId, false)) {
            $abuseCheck = $this->checkAbuseIPDB($ip, $tenantId);
            if (!$abuseCheck['allowed']) {
                return $abuseCheck;
            }
        }

        // Check 4: Has IP exceeded violation threshold?
        $violations = $this->getViolationCount($ip);
        $maxViolations = (int) $this->settingsService->get('IP_REPUTATION_MAX_VIOLATIONS', $tenantId, 10);

        if ($violations >= $maxViolations) {
            return [
                'allowed' => false,
                'reason' => 'violation_threshold_exceeded',
                'score' => max(0, 100 - $violations * 10),
            ];
        }

        // Calculate reputation score
        $score = max(0, 100 - $violations * 10);

        return [
            'allowed' => true,
            'reason' => null,
            'score' => $score,
        ];
    }

    /**
     * Record a security violation for an IP.
     *
     * @param string $ip
     * @param string $violationType
     * @param array $metadata
     * @param int|null $tenantId
     * @return void
     */
    public function recordViolation(string $ip, string $violationType, array $metadata = [], ?int $tenantId = null): void
    {
        if (!$this->settingsService->get('IP_REPUTATION_ENABLED', $tenantId, false)) {
            return;
        }

        $cacheKey = "ip_violations:{$ip}";
        $violations = Cache::get($cacheKey, []);
        
        $violations[] = [
            'type' => $violationType,
            'timestamp' => now()->toIso8601String(),
            'metadata' => $metadata,
        ];

        // Keep only last 100 violations
        $violations = array_slice($violations, -100);

        // Store for 30 days
        Cache::put($cacheKey, $violations, 30 * 24 * 60 * 60);

        Log::warning('IP violation recorded', [
            'ip' => $ip,
            'violation_type' => $violationType,
            'total_violations' => count($violations),
            'metadata' => $metadata,
        ]);

        // Check if IP should be auto-blocked
        $maxViolations = (int) $this->settingsService->get('IP_REPUTATION_MAX_VIOLATIONS', $tenantId, 10);
        if (count($violations) >= $maxViolations) {
            $this->blockIp($ip, $tenantId);
        }
    }

    /**
     * Get the violation count for an IP.
     *
     * @param string $ip
     * @return int
     */
    protected function getViolationCount(string $ip): int
    {
        $cacheKey = "ip_violations:{$ip}";
        $violations = Cache::get($cacheKey, []);
        
        // Count only violations in the last 24 hours
        $recentViolations = array_filter($violations, function ($violation) {
            return now()->subHours(24)->lte(\Carbon\Carbon::parse($violation['timestamp']));
        });

        return count($recentViolations);
    }

    /**
     * Check if an IP is in the blocked list.
     *
     * @param string $ip
     * @param int|null $tenantId
     * @return bool
     */
    protected function isIpBlocked(string $ip, ?int $tenantId = null): bool
    {
        $blockedIps = $this->settingsService->get('IP_REPUTATION_BLOCKED_IPS', $tenantId, '');
        $blockedIpsArray = array_filter(explode(',', $blockedIps));

        foreach ($blockedIpsArray as $blockedIp) {
            if ($this->ipMatches($ip, $blockedIp)) {
                return true;
            }
        }

        // Check dynamic block list
        return Cache::has("ip_blocked_dynamic:{$ip}");
    }

    /**
     * Check if an IP is in the trusted list.
     *
     * @param string $ip
     * @param int|null $tenantId
     * @return bool
     */
    protected function isIpTrusted(string $ip, ?int $tenantId = null): bool
    {
        $trustedIps = $this->settingsService->get('IP_REPUTATION_TRUSTED_IPS', $tenantId, '');
        $trustedIpsArray = array_filter(explode(',', $trustedIps));

        foreach ($trustedIpsArray as $trustedIp) {
            if ($this->ipMatches($ip, $trustedIp)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if an IP matches a CIDR range or exact IP.
     *
     * @param string $ip
     * @param string $range
     * @return bool
     */
    protected function ipMatches(string $ip, string $range): bool
    {
        // Exact match
        if ($ip === $range) {
            return true;
        }

        // CIDR match
        if (str_contains($range, '/')) {
            return $this->cidrMatch($ip, $range);
        }

        return false;
    }

    /**
     * Check if an IP matches a CIDR range.
     *
     * @param string $ip
     * @param string $cidr
     * @return bool
     */
    protected function cidrMatch(string $ip, string $cidr): bool
    {
        [$range, $netmask] = explode('/', $cidr, 2);
        $rangeDecimal = ip2long($range);
        $ipDecimal = ip2long($ip);
        $wildcardDecimal = pow(2, (32 - $netmask)) - 1;
        $netmaskDecimal = ~$wildcardDecimal;

        return ($ipDecimal & $netmaskDecimal) === ($rangeDecimal & $netmaskDecimal);
    }

    /**
     * Block an IP address.
     *
     * @param string $ip
     * @param int|null $durationHours
     * @param int|null $tenantId
     * @return void
     */
    public function blockIp(string $ip, ?int $durationHours = null, ?int $tenantId = null): void
    {
        $durationHours = $durationHours ?? (int) $this->settingsService->get('IP_REPUTATION_BLOCK_DURATION_HOURS', $tenantId, 24);
        
        Cache::put("ip_blocked_dynamic:{$ip}", true, $durationHours * 60 * 60);

        Log::critical('IP blocked due to reputation violations', [
            'ip' => $ip,
            'duration_hours' => $durationHours,
        ]);
    }

    /**
     * Unblock an IP address.
     *
     * @param string $ip
     * @return void
     */
    public function unblockIp(string $ip): void
    {
        Cache::forget("ip_blocked_dynamic:{$ip}");
        Cache::forget("ip_violations:{$ip}");

        Log::info('IP unblocked', ['ip' => $ip]);
    }

    /**
     * Get reputation statistics for an IP.
     *
     * @param string $ip
     * @param int|null $tenantId
     * @return array
     */
    public function getIpStats(string $ip, ?int $tenantId = null): array
    {
        $cacheKey = "ip_violations:{$ip}";
        $violations = Cache::get($cacheKey, []);

        $violationCounts = [];
        foreach ($violations as $violation) {
            $type = $violation['type'];
            if (!isset($violationCounts[$type])) {
                $violationCounts[$type] = 0;
            }
            $violationCounts[$type]++;
        }

        return [
            'ip' => $ip,
            'total_violations' => count($violations),
            'violation_counts' => $violationCounts,
            'is_blocked' => $this->isIpBlocked($ip, $tenantId),
            'is_trusted' => $this->isIpTrusted($ip, $tenantId),
            'score' => max(0, 100 - count($violations) * 10),
        ];
    }

    /**
     * Check IP reputation using AbuseIPDB (free tier).
     *
     * @param string $ip
     * @param int|null $tenantId
     * @return array ['allowed' => bool, 'reason' => string|null, 'score' => int]
     */
    protected function checkAbuseIPDB(string $ip, ?int $tenantId = null): array
    {
        $apiKey = $this->settingsService->get('ABUSEIPDB_API_KEY', $tenantId);
        if (!$apiKey) {
            return ['allowed' => true, 'reason' => null, 'score' => 100];
        }

        // Cache AbuseIPDB results for 24 hours
        $cacheKey = "abuseipdb:{$ip}";
        $cachedResult = Cache::get($cacheKey);
        if ($cachedResult !== null) {
            return $cachedResult;
        }

        try {
            $response = Http::timeout(5)->get('https://api.abuseipdb.com/api/v2/check', [
                'ipAddress' => $ip,
                'maxAgeInDays' => 90,
            ], [
                'Key' => $apiKey,
                'Accept' => 'application/json',
            ]);

            if (!$response->successful()) {
                Log::warning('AbuseIPDB API error', [
                    'ip' => $ip,
                    'status' => $response->status(),
                ]);
                return ['allowed' => true, 'reason' => null, 'score' => 100];
            }

            $data = $response->json();
            $abuseConfidence = $data['data']['abuseConfidenceScore'] ?? 0;
            $totalReports = $data['data']['totalReports'] ?? 0;

            // Block if abuse confidence is high (> 50) or many reports (> 10)
            if ($abuseConfidence > 50 || $totalReports > 10) {
                $result = [
                    'allowed' => false,
                    'reason' => 'abuseipdb_reputation',
                    'score' => max(0, 100 - $abuseConfidence),
                ];
                Cache::put($cacheKey, $result, 24 * 60 * 60);
                return $result;
            }

            // Reduce score based on abuse confidence
            $score = max(50, 100 - $abuseConfidence);
            $result = ['allowed' => true, 'reason' => null, 'score' => $score];
            Cache::put($cacheKey, $result, 24 * 60 * 60);
            return $result;

        } catch (\Exception $e) {
            Log::error('AbuseIPDB request failed', [
                'ip' => $ip,
                'error' => $e->getMessage(),
            ]);
            return ['allowed' => true, 'reason' => null, 'score' => 100];
        }
    }
}
