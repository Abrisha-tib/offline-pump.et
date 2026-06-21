<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class GranularRateLimitService
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {}

    /**
     * Check if a request should be rate limited based on multiple dimensions.
     *
     * @param Request $request
     * @param string $key
     * @param int $maxAttempts
     * @param int $decayMinutes
     * @return array ['allowed' => bool, 'remaining' => int, 'retry_after' => int|null]
     */
    public function checkRateLimit(Request $request, string $key, int $maxAttempts, int $decayMinutes): array
    {
        $dimensions = $this->getRateLimitDimensions($request);
        $rateLimitKey = $this->generateRateLimitKey($key, $dimensions);

        return RateLimiter::attempt($rateLimitKey, $maxAttempts, function () {
            // Callback when rate limit is not exceeded
        }, $decayMinutes * 60);
    }

    /**
     * Get rate limiting dimensions from request.
     *
     * @param Request $request
     * @return array
     */
    protected function getRateLimitDimensions(Request $request): array
    {
        return [
            'user_id' => $request->user()?->id ?? 'guest',
            'ip' => $request->ip(),
            'device' => $this->getDeviceFingerprint($request),
            'endpoint' => $request->route()?->getName() ?? $request->path(),
        ];
    }

    /**
     * Generate a rate limit key from dimensions.
     *
     * @param string $key
     * @param array $dimensions
     * @return string
     */
    protected function generateRateLimitKey(string $key, array $dimensions): array
    {
        // Generate keys for different dimensions
        return [
            'user' => "{$key}:user:{$dimensions['user_id']}",
            'ip' => "{$key}:ip:{$dimensions['ip']}",
            'device' => "{$key}:device:{$dimensions['device']}",
            'endpoint' => "{$key}:endpoint:{$dimensions['endpoint']}",
            'combined' => "{$key}:combined:{$dimensions['user_id']}:{$dimensions['ip']}:{$dimensions['device']}",
        ];
    }

    /**
     * Get device fingerprint from request.
     *
     * @param Request $request
     * @return string
     */
    protected function getDeviceFingerprint(Request $request): string
    {
        $userAgent = $request->userAgent() ?? '';
        $acceptLanguage = $request->header('Accept-Language') ?? '';
        
        return hash('sha256', $userAgent . $acceptLanguage);
    }

    /**
     * Record a rate limit violation.
     *
     * @param string $key
     * @param array $dimensions
     * @param array $metadata
     * @return void
     */
    public function recordViolation(string $key, array $dimensions, array $metadata = []): void
    {
        $cacheKey = "rate_limit_violations:{$key}";
        $violations = Cache::get($cacheKey, []);
        
        $violations[] = [
            'dimensions' => $dimensions,
            'timestamp' => now()->toIso8601String(),
            'metadata' => $metadata,
        ];

        // Keep only last 1000 violations
        $violations = array_slice($violations, -1000);

        // Store for 7 days
        Cache::put($cacheKey, $violations, 7 * 24 * 60 * 60);
    }

    /**
     * Get rate limit statistics for a key.
     *
     * @param string $key
     * @return array
     */
    public function getRateLimitStats(string $key): array
    {
        $cacheKey = "rate_limit_violations:{$key}";
        $violations = Cache::get($cacheKey, []);

        $dimensionCounts = [
            'user' => [],
            'ip' => [],
            'device' => [],
            'endpoint' => [],
        ];

        foreach ($violations as $violation) {
            foreach ($dimensionCounts as $dimension => &$counts) {
                $value = $violation['dimensions'][$dimension] ?? 'unknown';
                if (!isset($counts[$value])) {
                    $counts[$value] = 0;
                }
                $counts[$value]++;
            }
        }

        return [
            'key' => $key,
            'total_violations' => count($violations),
            'dimension_counts' => $dimensionCounts,
        ];
    }
}
