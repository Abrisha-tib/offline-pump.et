<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * IP-Based Rate Limiting Middleware
 *
 * Provides infrastructure-level rate limiting to prevent resource exhaustion
 * and add defense-in-depth against automated attacks.
 */
class IpRateLimit
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        $key = "ip_rate_limit:{$ip}";

        // Get rate limit configuration
        $maxRequests = (int) config('security.ip_rate_limit.max_requests', 1000);
        $decayMinutes = (int) config('security.ip_rate_limit.decay_minutes', 1);

        // Check if IP is blocked
        if ($this->isIpBlocked($ip)) {
            return response()->json([
                'success' => false,
                'message' => 'Your IP has been temporarily blocked due to suspicious activity.',
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        // Increment request counter
        $requests = Cache::increment($key, 1, 1);

        // Set expiration if this is the first request
        if ($requests === 1) {
            Cache::expire($key, $decayMinutes * 60);
        }

        // Check if rate limit exceeded
        if ($requests > $maxRequests) {
            // Log the rate limit violation
            $this->logRateLimitViolation($ip, $requests, $request);

            // Block IP if threshold exceeded significantly
            if ($requests > $maxRequests * 2) {
                $this->blockIp($ip, $decayMinutes * 5);
            }

            return response()->json([
                'success' => false,
                'message' => 'Too many requests. Please slow down.',
                'retry_after' => $decayMinutes * 60,
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        // Add rate limit headers
        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', $maxRequests);
        $response->headers->set('X-RateLimit-Remaining', max(0, $maxRequests - $requests));

        return $response;
    }

    /**
     * Check if an IP is currently blocked.
     *
     * @param string $ip
     * @return bool
     */
    protected function isIpBlocked(string $ip): bool
    {
        return Cache::has("ip_blocked:{$ip}");
    }

    /**
     * Block an IP for a specified duration.
     *
     * @param string $ip
     * @param int $seconds
     * @return void
     */
    protected function blockIp(string $ip, int $seconds): void
    {
        Cache::put("ip_blocked:{$ip}", true, $seconds);
        
        // Log the IP block
        \Log::warning('IP blocked due to rate limit violation', [
            'ip' => $ip,
            'duration' => $seconds,
        ]);
    }

    /**
     * Log a rate limit violation.
     *
     * @param string $ip
     * @param int $requests
     * @param Request $request
     * @return void
     */
    protected function logRateLimitViolation(string $ip, int $requests, Request $request): void
    {
        \Log::warning('Rate limit violation detected', [
            'ip' => $ip,
            'requests' => $requests,
            'path' => $request->path(),
            'method' => $request->method(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
