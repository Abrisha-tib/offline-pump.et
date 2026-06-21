<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AuditAnalyticsService
{
    public function getActivityTimeline(int $days = 30): array
    {
        return CacheService::getAuditAnalytics('timeline', $days, function () use ($days) {
            return $this->calculateActivityTimeline($days);
        });
    }

    private function calculateActivityTimeline(int $days): array
    {
        $query = AuditLog::query()
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays($days))
            ->groupBy('date')
            ->orderBy('date');

        $results = $query->get();

        return [
            'labels' => $results->pluck('date')->toArray(),
            'data' => $results->pluck('count')->toArray(),
        ];
    }

    public function getActionStatistics(int $days = 30): array
    {
        return CacheService::getAuditAnalytics('actions', $days, function () use ($days) {
            return $this->calculateActionStatistics($days);
        });
    }

    private function calculateActionStatistics(int $days): array
    {
        $query = AuditLog::query()
            ->selectRaw('action, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays($days))
            ->groupBy('action')
            ->orderByDesc('count')
            ->limit(10);

        $results = $query->get();

        return [
            'labels' => $results->map(fn($r) => (new AuditLog(['action' => $r->action]))->action_label)->toArray(),
            'data' => $results->pluck('count')->toArray(),
        ];
    }

    public function getSeverityDistribution(int $days = 30): array
    {
        return CacheService::getAuditAnalytics('severity', $days, function () use ($days) {
            return $this->calculateSeverityDistribution($days);
        });
    }

    private function calculateSeverityDistribution(int $days): array
    {
        $query = AuditLog::query()
            ->selectRaw('severity, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays($days))
            ->groupBy('severity')
            ->orderByRaw("FIELD(severity, 'critical', 'high', 'medium', 'low')");

        $results = $query->get();

        return [
            'labels' => $results->pluck('severity')->map(fn($s) => ucfirst($s))->toArray(),
            'data' => $results->pluck('count')->toArray(),
            'colors' => $results->pluck('severity')->map(function($s) {
                return match($s) {
                    'critical' => '#dc3545',
                    'high' => '#ffc107',
                    'medium' => '#0dcaf0',
                    default => '#6c757d',
                };
            })->toArray(),
        ];
    }

    public function getUserActivityHeatmap(int $days = 7): array
    {
        return CacheService::getAuditAnalytics('heatmap', $days, function () use ($days) {
            return $this->calculateUserActivityHeatmap($days);
        });
    }

    private function calculateUserActivityHeatmap(int $days): array
    {
        $query = AuditLog::query()
            ->selectRaw('HOUR(created_at) as hour, DAYOFWEEK(created_at) as day, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays($days))
            ->groupBy('hour', 'day')
            ->orderBy('day')
            ->orderBy('hour');

        $results = $query->get();

        // Format for heatmap
        $heatmap = [];
        foreach ($results as $result) {
            $heatmap[] = [
                'day' => $this->getDayName($result->day),
                'hour' => $result->hour,
                'count' => $result->count,
            ];
        }

        return $heatmap;
    }

    public function getTopUsers(int $days = 30, int $limit = 10): array
    {
        return CacheService::getAuditAnalytics('topusers', $days, function () use ($days, $limit) {
            return $this->calculateTopUsers($days, $limit);
        });
    }

    private function calculateTopUsers(int $days, int $limit): array
    {
        $query = AuditLog::query()
            ->selectRaw('user_id, COUNT(*) as count')
            ->whereNotNull('user_id')
            ->where('created_at', '>=', now()->subDays($days))
            ->groupBy('user_id')
            ->orderByDesc('count')
            ->limit($limit)
            ->with('user:id,name');

        $results = $query->get();

        return [
            'labels' => $results->map(fn($r) => $r->user->name ?? 'Unknown')->toArray(),
            'data' => $results->pluck('count')->toArray(),
        ];
    }

    public function getAnomalies(int $days = 7): array
    {
        $anomalies = [];

        // Check for multiple failed logins
        $failedLogins = $this->detectFailedLoginSpikes($days);
        if (!empty($failedLogins)) {
            $anomalies[] = [
                'type' => 'failed_logins',
                'severity' => 'high',
                'message' => 'Multiple failed login attempts detected',
                'data' => $failedLogins,
            ];
        }

        // Check for unusual IP addresses
        $unusualIps = $this->detectUnusualIpAddresses($days);
        if (!empty($unusualIps)) {
            $anomalies[] = [
                'type' => 'unusual_ips',
                'severity' => 'medium',
                'message' => 'Activity from unusual IP addresses',
                'data' => $unusualIps,
            ];
        }

        // Check for after-hours activity
        $afterHours = $this->detectAfterHoursActivity($days);
        if (!empty($afterHours)) {
            $anomalies[] = [
                'type' => 'after_hours',
                'severity' => 'medium',
                'message' => 'Unusual after-hours activity detected',
                'data' => $afterHours,
            ];
        }

        return $anomalies;
    }

    protected function detectFailedLoginSpikes(int $days): array
    {
        $query = AuditLog::query()
            ->where('action', 'auth.login_failed')
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('user_id, COUNT(*) as count')
            ->groupBy('user_id')
            ->having('count', '>', 5)
            ->with('user:id,name,email');

        return $query->get()->map(fn($r) => [
            'user' => $r->user->name ?? 'Unknown',
            'email' => $r->user->email ?? '',
            'attempts' => $r->count,
        ])->toArray();
    }

    protected function detectUnusualIpAddresses(int $days): array
    {
        // Get IPs that appeared only recently (not in historical data)
        $recentIps = AuditLog::query()
            ->where('created_at', '>=', now()->subDays($days))
            ->whereNotNull('ip')
            ->distinct()
            ->pluck('ip');

        $historicalIps = AuditLog::query()
            ->where('created_at', '<', now()->subDays($days))
            ->where('created_at', '>=', now()->subDays($days * 4))
            ->whereNotNull('ip')
            ->distinct()
            ->pluck('ip');

        $newIps = $recentIps->diff($historicalIps);

        return $newIps->take(10)->map(fn($ip) => [
            'ip' => $ip,
            'first_seen' => AuditLog::where('ip', $ip)->min('created_at'),
        ])->toArray();
    }

    protected function detectAfterHoursActivity(int $days): array
    {
        // Define business hours (9 AM - 6 PM)
        $query = AuditLog::query()
            ->whereRaw('(HOUR(created_at) < 9 OR HOUR(created_at) >= 18)')
            ->where('created_at', '>=', now()->subDays($days))
            ->whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as count')
            ->groupBy('user_id')
            ->having('count', '>', 10)
            ->with('user:id,name');

        return $query->get()->map(fn($r) => [
            'user' => $r->user->name ?? 'Unknown',
            'activities' => $r->count,
        ])->toArray();
    }

    protected function getDayName(int $dayOfWeek): string
    {
        return match($dayOfWeek) {
            1 => 'Sunday',
            2 => 'Monday',
            3 => 'Tuesday',
            4 => 'Wednesday',
            5 => 'Thursday',
            6 => 'Friday',
            7 => 'Saturday',
            default => 'Unknown',
        };
    }

    public function getSummaryStats(int $days = 30): array
    {
        return CacheService::getAuditSummary($days, function () use ($days) {
            return $this->calculateSummaryStats($days);
        });
    }

    private function calculateSummaryStats(int $days): array
    {
        $query = AuditLog::query()
            ->where('created_at', '>=', now()->subDays($days));

        $total = $query->count();
        $critical = (clone $query)->where('severity', 'critical')->count();
        $high = (clone $query)->where('severity', 'high')->count();
        $uniqueUsers = (clone $query)->distinct('user_id')->count('user_id');
        $failedLogins = (clone $query)->where('action', 'auth.login_failed')->count();

        return [
            'total_events' => $total,
            'critical_events' => $critical,
            'high_severity_events' => $high,
            'unique_users' => $uniqueUsers,
            'failed_logins' => $failedLogins,
            'avg_per_day' => round($total / $days, 1),
        ];
    }
}
