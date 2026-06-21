<?php

namespace App\Services;

use App\Models\IpBan;
use App\Models\SecurityIncident;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class IpBanService
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    /**
     * Check if an IP is currently banned.
     * Uses cache-aside pattern: check cache first, fallback to database.
     */
    public function isBanned(string $ip): bool
    {
        $cacheKey = "ip_banned:{$ip}";
        
        // Check cache first
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached === true;
        }

        // Cache miss - check database
        $ban = IpBan::where('ip', $ip)
            ->active()
            ->valid()
            ->first();

        $isBanned = $ban !== null && $ban->isActive();

        // Populate cache with appropriate TTL
        if ($isBanned && $ban->banned_until) {
            Cache::put($cacheKey, true, $ban->banned_until);
        } else {
            Cache::put($cacheKey, false, now()->addMinutes(5));
        }

        return $isBanned;
    }

    /**
     * Get the remaining ban time for an IP in seconds.
     */
    public function getBanRemainingTime(string $ip): int
    {
        $cacheKey = "ip_banned_until:{$ip}";
        
        // Check cache first
        $cached = Cache::get($cacheKey);
        if ($cached) {
            return max(0, $cached->timestamp - now()->timestamp);
        }

        // Cache miss - check database
        $ban = IpBan::where('ip', $ip)
            ->active()
            ->valid()
            ->first();

        if (!$ban || !$ban->banned_until) {
            Cache::put($cacheKey, null, now()->addMinutes(5));
            return 0;
        }

        $remaining = max(0, $ban->banned_until->timestamp - now()->timestamp);
        Cache::put($cacheKey, $ban->banned_until, $ban->banned_until);

        return $remaining;
    }

    /**
     * Ban an IP for a specified duration.
     * Stores in database and updates cache.
     */
    public function banIp(string $ip, int $durationMinutes = 60, string $reason = 'security_incident', ?string $incidentType = null, array $metadata = []): void
    {
        $bannedUntil = now()->addMinutes($durationMinutes);

        // Store in database (source of truth)
        // First try to find any existing ban (active or inactive) for this IP
        $existingBan = IpBan::where('ip', $ip)->first();
        
        if ($existingBan) {
            // Reactivate existing ban
            $existingBan->update([
                'banned_until' => $bannedUntil,
                'reason' => $reason,
                'incident_type' => $incidentType,
                'metadata' => $metadata,
                'is_active' => true,
                'auto_unbanned_at' => null,
            ]);
        } else {
            // Create new ban
            IpBan::create([
                'ip' => $ip,
                'banned_until' => $bannedUntil,
                'reason' => $reason,
                'incident_type' => $incidentType,
                'metadata' => $metadata,
                'is_active' => true,
            ]);
        }

        // Update cache
        Cache::put("ip_banned:{$ip}", true, $bannedUntil);
        Cache::put("ip_banned_until:{$ip}", $bannedUntil, $bannedUntil);
        
        Log::warning('IP banned', [
            'ip' => $ip,
            'banned_until' => $bannedUntil->toIso8601String(),
            'duration_minutes' => $durationMinutes,
            'reason' => $reason,
        ]);
    }

    /**
     * Record a CRITICAL security incident for an IP.
     * If the IP exceeds the threshold, ban it automatically.
     * Stores incidents in database and uses cache for counting.
     */
    public function recordCriticalIncident(string $ip, string $incidentType, array $metadata = []): void
    {
        $threshold = (int) config('security.ip_ban_critical_threshold', 3);
        $windowMinutes = (int) config('security.ip_ban_window_minutes', 60);
        $banDurationMinutes = (int) config('security.ip_ban_duration_minutes', 60);

        // Store incident in database (source of truth)
        SecurityIncident::create([
            'ip' => $ip,
            'user_id' => $metadata['user_id'] ?? null,
            'incident_type' => $incidentType,
            'severity' => 'critical',
            'metadata' => $metadata,
            'user_agent' => $metadata['user_agent'] ?? null,
            'url' => $metadata['url'] ?? null,
            'occurred_at' => now(),
        ]);

        // Get incident count from database within time window
        $incidentCount = SecurityIncident::byIp($ip)
            ->byType($incidentType)
            ->critical()
            ->withinWindow($windowMinutes)
            ->count();

        // Update cache for fast subsequent checks
        $cacheKey = "ip_critical_incidents:{$ip}";
        Cache::put($cacheKey, $incidentCount, now()->addMinutes($windowMinutes));

        // Check if threshold exceeded
        if ($incidentCount >= $threshold) {
            $this->banIp($ip, $banDurationMinutes, "critical_incident_threshold_exceeded:{$incidentType}", $incidentType, $metadata);
            
            Log::critical('IP auto-banned due to CRITICAL incident threshold', [
                'ip' => $ip,
                'incident_count' => $incidentCount,
                'threshold' => $threshold,
                'window_minutes' => $windowMinutes,
                'incident_type' => $incidentType,
                'metadata' => $metadata,
            ]);

            // Also log to audit service
            $this->auditService->record([
                'user_id' => null,
                'action' => 'ip_auto_banned',
                'severity' => 'critical',
                'ip' => $ip,
                'user_agent' => $metadata['user_agent'] ?? null,
                'meta' => [
                    'incident_count' => $incidentCount,
                    'threshold' => $threshold,
                    'incident_type' => $incidentType,
                    'ban_duration_minutes' => $banDurationMinutes,
                ],
            ]);
        }
    }

    /**
     * Manually unban an IP.
     * Updates database and clears cache.
     */
    public function unbanIp(string $ip): void
    {
        // Deactivate in database
        IpBan::where('ip', $ip)->active()->update([
            'is_active' => false,
            'auto_unbanned_at' => now(),
        ]);

        // Clear cache
        Cache::forget("ip_banned:{$ip}");
        Cache::forget("ip_banned_until:{$ip}");
        Cache::forget("ip_critical_incidents:{$ip}");
        
        Log::info('IP manually unbanned', [
            'ip' => $ip,
        ]);
    }

    /**
     * Get the number of CRITICAL incidents for an IP within the time window.
     * Uses cache-aside pattern.
     */
    public function getCriticalIncidentCount(string $ip): int
    {
        $cacheKey = "ip_critical_incidents:{$ip}";
        $windowMinutes = (int) config('security.ip_ban_window_minutes', 60);
        
        // Check cache first
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return (int) $cached;
        }

        // Cache miss - query database
        $incidentCount = SecurityIncident::byIp($ip)
            ->critical()
            ->withinWindow($windowMinutes)
            ->count();

        // Populate cache
        Cache::put($cacheKey, $incidentCount, now()->addMinutes($windowMinutes));
        
        return $incidentCount;
    }

    /**
     * Clean up expired bans from database.
     * Should be run periodically (e.g., via scheduled task).
     */
    public function cleanupExpiredBans(): int
    {
        $expiredCount = IpBan::active()
            ->where('banned_until', '<', now())
            ->update([
                'is_active' => false,
                'auto_unbanned_at' => now(),
            ]);

        if ($expiredCount > 0) {
            Log::info('Cleaned up expired IP bans', ['count' => $expiredCount]);
        }

        return $expiredCount;
    }
}
