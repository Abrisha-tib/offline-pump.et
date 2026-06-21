<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\GranularRateLimitService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware for granular rate limiting across multiple dimensions.
 * Limits requests per user, IP, device, and endpoint independently.
 */
class GranularRateLimit
{
    public function __construct(
        private readonly GranularRateLimitService $rateLimitService,
        private readonly AuditService $auditService,
    ) {}

    public function handle(Request $request, Closure $next, string $key, int $maxAttempts = 60, int $decayMinutes = 1): Response
    {
        $check = $this->rateLimitService->checkRateLimit($request, $key, $maxAttempts, $decayMinutes);

        if (!$check['allowed']) {
            $dimensions = $this->rateLimitService->getRateLimitDimensions($request);
            
            // Record violation
            $this->rateLimitService->recordViolation($key, $dimensions, [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
            ]);

            // Log to audit
            $this->auditService->record([
                'user_id' => $request->user()?->id,
                'action' => 'granular_rate_limit_exceeded',
                'severity' => 'warning',
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'rate_limit_key' => $key,
                    'max_attempts' => $maxAttempts,
                    'decay_minutes' => $decayMinutes,
                    'dimensions' => $dimensions,
                    'retry_after' => $check['retry_after'],
                ],
            ]);

            // Return rate limit response
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Too many requests. Please slow down.',
                    'error' => 'rate_limit_exceeded',
                    'retry_after' => $check['retry_after'],
                    'remaining' => $check['remaining'],
                ], 429)->header('Retry-After', $check['retry_after']);
            }

            return response()->view('errors.429', [
                'message' => 'Too many requests. Please slow down.',
                'retry_after' => $check['retry_after'],
            ], 429)->header('Retry-After', $check['retry_after']);
        }

        // Add rate limit headers to response
        $response = $next($request);
        
        if ($response instanceof Response) {
            $response->headers->set('X-RateLimit-Limit', $maxAttempts);
            $response->headers->set('X-RateLimit-Remaining', $check['remaining']);
            if ($check['retry_after']) {
                $response->headers->set('X-RateLimit-Reset', $check['retry_after']);
            }
        }

        return $response;
    }
}
