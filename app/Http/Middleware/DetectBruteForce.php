<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Services\LogChannelService;

/**
 * Middleware to detect and prevent brute-force attacks
 * Implements rate limiting and account lockout
 */
class DetectBruteForce
{
    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        $identifier = $request->input('email') ?? $request->input('username') ?? $ip;

        // Get rate limit configuration
        $maxAttempts = (int) config('logging.max_attempts', 5);
        $decayMinutes = (int) config('logging.decay_minutes', 15);

        // Check if this IP/identifier is rate-limited
        $attemptsKey = "login_attempts:{$identifier}";
        $lockoutKey = "lockout:{$identifier}";

        $attempts = Cache::get($attemptsKey, 0);
        $isLocked = Cache::get($lockoutKey, false);

        if ($isLocked) {
            LogChannelService::forwardSecurityEvent('login_attempt_while_locked', [
                'identifier' => $identifier,
                'ip' => $ip,
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'message' => 'Too many login attempts. Please try again later.',
                'locked' => true,
            ], 429);
        }

        $response = $next($request);

        // If authentication failed, increment attempts
        if ($response->getStatusCode() === 401 || $response->getStatusCode() === 422) {
            Cache::increment($attemptsKey);
            Cache::put($attemptsKey, Cache::get($attemptsKey), now()->addMinutes($decayMinutes));

            $currentAttempts = Cache::get($attemptsKey);

            // Log suspicious activity
            if ($currentAttempts >= $maxAttempts) {
                // Lock the account/IP
                $lockoutDuration = (int) config('logging.lockout_duration', 30);
                Cache::put($lockoutKey, true, now()->addMinutes($lockoutDuration));

                LogChannelService::logCriticalIncident('brute_force_detected', [
                    'identifier' => $identifier,
                    'ip' => $ip,
                    'attempts' => $currentAttempts,
                    'locked_until' => now()->addMinutes($lockoutDuration)->toIso8601String(),
                    'user_agent' => $request->userAgent(),
                ]);

                return response()->json([
                    'message' => 'Too many failed login attempts. Account locked temporarily.',
                    'locked' => true,
                    'attempts' => $currentAttempts,
                ], 429);
            }

            // Log failed attempt
            LogChannelService::forwardSecurityEvent('login_failed', [
                'identifier' => $identifier,
                'ip' => $ip,
                'attempts' => $currentAttempts,
                'user_agent' => $request->userAgent(),
            ]);
        }

        // Reset attempts on successful login
        if ($response->getStatusCode() === 200 || $response->getStatusCode() === 302) {
            Cache::forget($attemptsKey);
        }

        return $response;
    }
}
