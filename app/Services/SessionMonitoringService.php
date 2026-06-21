<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Session Monitoring Service
 *
 * Detects unusual session patterns such as multiple concurrent sessions,
 * rapid login failures, and potential session hijacking attempts.
 */
class SessionMonitoringService
{
    /**
     * Check if a user has exceeded their concurrent session limit.
     *
     * @param int $userId
     * @return array ['allowed' => bool, 'current' => int, 'max' => int, 'sessions' => array]
     */
    public function checkConcurrentSessions(int $userId): array
    {
        $maxSessions = (int) config('security.session_monitoring.max_concurrent_sessions', 3);
        $currentSessions = $this->getActiveSessionCount($userId);

        $allowed = $currentSessions < $maxSessions;

        return [
            'allowed' => $allowed,
            'current' => $currentSessions,
            'max' => $maxSessions,
            'remaining' => max(0, $maxSessions - $currentSessions),
        ];
    }

    /**
     * Get the number of active sessions for a user.
     *
     * @param int $userId
     * @return int
     */
    protected function getActiveSessionCount(int $userId): int
    {
        $cacheKey = "user_sessions:{$userId}";

        return Cache::remember($cacheKey, 5, function () use ($userId) {
            return DB::table('sessions')
                ->where('user_id', $userId)
                ->where('last_activity', '>=', now()->subMinutes((int) config('security.session_monitoring.timeout_minutes', 60)))
                ->count();
        });
    }

    /**
     * Record a login attempt for rate limiting.
     *
     * @param string $ip
     * @param string|null $email
     * @param bool $success
     * @return array ['blocked' => bool, 'attempts' => int, 'remaining' => int]
     */
    public function recordLoginAttempt(string $ip, ?string $email, bool $success): array
    {
        $maxAttempts = (int) config('security.session_monitoring.max_login_attempts_per_ip_per_hour', 10);
        $windowMinutes = 60;

        $cacheKey = "login_attempts:{$ip}";
        $attempts = Cache::get($cacheKey, 0);

        if (!$success) {
            $attempts++;
            Cache::put($cacheKey, $attempts, $windowMinutes * 60);

            // Log the failed attempt
            Log::warning('Failed login attempt', [
                'ip' => $ip,
                'email' => $email,
                'attempts' => $attempts,
            ]);
        } else {
            // Reset counter on successful login
            Cache::forget($cacheKey);
            $attempts = 0;
        }

        $blocked = $attempts >= $maxAttempts;
        $remaining = max(0, $maxAttempts - $attempts);

        if ($blocked) {
            Log::critical('IP blocked due to excessive login attempts', [
                'ip' => $ip,
                'attempts' => $attempts,
                'max_attempts' => $maxAttempts,
            ]);
        }

        return [
            'blocked' => $blocked,
            'attempts' => $attempts,
            'remaining' => $remaining,
            'max' => $maxAttempts,
        ];
    }

    /**
     * Check if an IP is currently blocked due to login attempts.
     *
     * @param string $ip
     * @return bool
     */
    public function isIpBlockedForLogin(string $ip): bool
    {
        $maxAttempts = (int) config('security.session_monitoring.max_login_attempts_per_ip_per_hour', 10);
        $attempts = Cache::get("login_attempts:{$ip}", 0);

        return $attempts >= $maxAttempts;
    }

    /**
     * Detect potential session hijacking by checking for unusual IP changes.
     *
     * @param int $userId
     * @param string $currentIp
     * @return array ['suspicious' => bool, 'reason' => string|null, 'previous_ips' => array]
     */
    public function detectSessionHijacking(int $userId, string $currentIp): array
    {
        $cacheKey = "user_ips:{$userId}";
        $previousIps = Cache::get($cacheKey, []);

        // Add current IP to history
        if (!in_array($currentIp, $previousIps)) {
            $previousIps[] = $currentIp;
            // Keep only last 5 IPs
            $previousIps = array_slice($previousIps, -5);
            Cache::put($cacheKey, $previousIps, 24 * 60 * 60); // 24 hours
        }

        // Check if user has too many different IPs in short time
        if (count($previousIps) > 3) {
            return [
                'suspicious' => true,
                'reason' => 'multiple_ips_detected',
                'previous_ips' => $previousIps,
            ];
        }

        return [
            'suspicious' => false,
            'reason' => null,
            'previous_ips' => $previousIps,
        ];
    }

    /**
     * Terminate all sessions for a user except the current one.
     *
     * @param int $userId
     * @param string $currentSessionId
     * @return int Number of sessions terminated
     */
    public function terminateOtherSessions(int $userId, string $currentSessionId): int
    {
        return DB::table('sessions')
            ->where('user_id', $userId)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }

    /**
     * Get session statistics for a user.
     *
     * @param int $userId
     * @return array
     */
    public function getSessionStats(int $userId): array
    {
        return [
            'active_sessions' => $this->getActiveSessionCount($userId),
            'max_concurrent' => (int) config('security.session_monitoring.max_concurrent_sessions', 3),
            'timeout_minutes' => (int) config('security.session_monitoring.timeout_minutes', 60),
        ];
    }
}
