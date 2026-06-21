<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\LogChannelService;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Detects automated attacks through request timing analysis.
 *
 * Tracks the timing between consecutive requests from the same user/IP.
 * Automated tools typically make requests at consistent, superhuman speeds.
 * Humans have natural variation and delays between actions.
 * Uses hierarchical settings: tenant override → platform default → ENV fallback.
 */
class DetectAutomatedRequestTiming
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly SettingsService $settingsService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id ?? 'guest';
        $ip = $request->ip();
        $key = "request_timing:{$userId}:{$ip}";

        $tenantId = \App\Support\Tenant::get()?->id ?? null;

        // Use hierarchical settings: tenant override → platform default → ENV fallback
        $minIntervalMs = (int) $this->settingsService->get('AUTOMATED_TIMING_MIN_INTERVAL_MS', $tenantId, 500);
        $maxConsistentRequests = (int) $this->settingsService->get('AUTOMATED_TIMING_MAX_CONSISTENT', $tenantId, 10);
        $windowSeconds = (int) $this->settingsService->get('AUTOMATED_TIMING_WINDOW_SECONDS', $tenantId, 60);

        $lastRequestTime = Cache::get($key);
        $currentTime = microtime(true);

        if ($lastRequestTime) {
            $intervalMs = ($currentTime - $lastRequestTime) * 1000;

            // If requests are too fast and consistent, likely automated
            if ($intervalMs < $minIntervalMs) {
                $consistentCount = (int) Cache::get("{$key}:consistent", 0) + 1;
                Cache::put("{$key}:consistent", $consistentCount, now()->addSeconds($windowSeconds));

                if ($consistentCount >= $maxConsistentRequests) {
                    LogChannelService::logCriticalIncident('automated_request_timing_detected', [
                        'user_id' => $userId,
                        'ip' => $ip,
                        'interval_ms' => $intervalMs,
                        'consistent_count' => $consistentCount,
                        'min_interval_ms' => $minIntervalMs,
                        'url' => $request->fullUrl(),
                        'user_agent' => $request->userAgent(),
                    ]);

                    $this->auditService->record([
                        'user_id' => $userId,
                        'action' => 'automated_request_timing_detected',
                        'severity' => 'critical',
                        'ip' => $ip,
                        'user_agent' => $request->userAgent(),
                        'meta' => [
                            'interval_ms' => $intervalMs,
                            'consistent_count' => $consistentCount,
                            'min_interval_ms' => $minIntervalMs,
                            'url' => $request->fullUrl(),
                        ],
                    ]);

                    // Flag for CAPTCHA
                    if (config('security.captcha_after_rate_limit', true)) {
                        $captchaDuration = (int) config('security.captcha_duration_minutes', 30);
                        \App\Http\Middleware\RequireCaptchaAfterRateLimit::flagForCaptcha("{$userId}", $captchaDuration);
                    }

                    return response()->json([
                        'message' => 'Suspicious activity detected. Please complete CAPTCHA to continue.',
                    ], 429);
                }
            } else {
                // Reset consistent counter if timing is normal
                Cache::forget("{$key}:consistent");
            }
        }

        // Update last request time
        Cache::put($key, $currentTime, now()->addSeconds($windowSeconds));

        return $next($request);
    }
}
