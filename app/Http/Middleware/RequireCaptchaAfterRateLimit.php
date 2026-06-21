<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to require CAPTCHA verification after rate limit violations.
 * 
 * When a user hits a rate limit, this middleware marks their session as requiring
 * CAPTCHA verification for subsequent high-risk operations. The CAPTCHA requirement
 * expires after a configurable time window.
 *
 * Uses cache-only for CAPTCHA flag (temporary, high-frequency operation).
 */
class RequireCaptchaAfterRateLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id ?? $request->ip();
        
        // Check if this user/IP has been flagged for CAPTCHA requirement (cache-only)
        $cacheKey = "captcha_required:{$userId}";
        $requiresCaptcha = Cache::get($cacheKey, false);

        if ($requiresCaptcha) {
            // Check if CAPTCHA token is present in the request
            $captchaToken = $request->input('cf-turnstile-response') ?? $request->header('X-Turnstile-Token');
            
            if (!$captchaToken) {
                // Return response indicating CAPTCHA is required
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'message' => 'CAPTCHA verification required. Please complete the CAPTCHA challenge.',
                        'error' => 'captcha_required',
                        'requires_captcha' => true,
                    ], 422);
                }

                return redirect()->back()
                    ->with('requires_captcha', true)
                    ->with('captcha_message', 'Please complete the CAPTCHA verification to continue.');
            }

            // Verify the CAPTCHA token (using existing VerifyTurnstile middleware logic)
            $turnstileSecret = config('services.turnstile.secret');
            if (!$turnstileSecret) {
                // If Turnstile is not configured, allow the request
                return $next($request);
            }

            $response = \Illuminate\Support\Facades\Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $turnstileSecret,
                'response' => $captchaToken,
                'remoteip' => $request->ip(),
            ]);

            if (!$response->json('success')) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'message' => 'CAPTCHA verification failed. Please try again.',
                        'error' => 'captcha_failed',
                        'requires_captcha' => true,
                    ], 422);
                }

                return redirect()->back()
                    ->with('requires_captcha', true)
                    ->with('captcha_message', 'CAPTCHA verification failed. Please try again.')
                    ->withInput();
            }

            // CAPTCHA verified successfully, clear the requirement (cache-only)
            Cache::forget($cacheKey);
        }

        return $next($request);
    }

    /**
     * Flag a user/IP as requiring CAPTCHA verification.
     * Call this method when a rate limit is violated.
     * Uses cache-only (temporary flag, expires automatically).
     */
    public static function flagForCaptcha(string $userId, int $durationMinutes = 30): void
    {
        $cacheKey = "captcha_required:{$userId}";
        
        // Store in cache only (temporary flag)
        Cache::put($cacheKey, true, now()->addMinutes($durationMinutes));
    }
}
