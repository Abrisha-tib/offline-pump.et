<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\IpBanService;
use App\Services\LogChannelService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Detects anomalous bulk deletion behaviour in the Super Admin interface.
 *
 * Tracks how many bulk-delete requests an authenticated super admin makes within a
 * rolling window. If the count exceeds the configured threshold the request is
 * rejected with HTTP 429 and a CRITICAL security incident is logged.
 *
 * The threshold and window are controlled by:
 * config('superadmin.bulk_delete_anomaly_threshold')
 * config('superadmin.bulk_delete_anomaly_window_minutes')
 */
class DetectAnomalousSuperBatchDelete
{
    public function __construct(
        private readonly IpBanService $ipBanService,
        private readonly AuditService $auditService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $userId    = $request->user()?->id ?? 'guest';
        $ip        = $request->ip();
        $cacheKey  = "super_batch_delete_anomaly:{$userId}:{$ip}";
        $threshold = (int) config('superadmin.bulk_delete_anomaly_threshold', 5);
        $windowMin = (int) config('superadmin.bulk_delete_anomaly_window_minutes', 60);

        $attempts = (int) Cache::get($cacheKey, 0);

        if ($attempts >= $threshold) {
            LogChannelService::logCriticalIncident('anomalous_super_batch_delete_detected', [
                'user_id'    => $userId,
                'ip'         => $ip,
                'attempts'   => $attempts,
                'threshold'  => $threshold,
                'user_agent' => $request->userAgent(),
                'url'        => $request->fullUrl(),
            ]);

            // Also log to audit database for super admin UI
            $this->auditService->record([
                'user_id'        => $userId,
                'action'         => 'anomalous_super_batch_delete_detected',
                'severity'       => 'critical',
                'ip'             => $ip,
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'attempts'  => $attempts,
                    'threshold' => $threshold,
                    'url'       => $request->fullUrl(),
                ],
            ]);

            // Record critical incident for IP ban tracking
            $this->ipBanService->recordCriticalIncident($ip, 'anomalous_super_batch_delete', [
                'user_id' => $userId,
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
            ]);

            // Flag user/IP for CAPTCHA requirement on next attempt
            if (config('security.captcha_after_rate_limit', true)) {
                $captchaDuration = (int) config('security.captcha_duration_minutes', 30);
                \App\Http\Middleware\RequireCaptchaAfterRateLimit::flagForCaptcha("{$userId}", $captchaDuration);
            }

            return response()->view('errors.429', [
                'message' => 'Too many super admin bulk-delete requests. Please wait before trying again.',
            ], 429)->withHeaders([
                'Retry-After' => $windowMin * 60,
            ]);
        }

        // Increment counter; reset window on first hit
        if ($attempts === 0) {
            Cache::put($cacheKey, 1, now()->addMinutes($windowMin));
        } else {
            Cache::increment($cacheKey);
        }

        return $next($request);
    }
}
