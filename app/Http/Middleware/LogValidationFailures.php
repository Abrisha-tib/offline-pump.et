<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Services\LogChannelService;

/**
 * Middleware to log input validation failures
 * Helps detect potential SQL injection or script injection attempts
 */
class LogValidationFailures
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Log validation failures (422 status)
        if ($response->getStatusCode() === 422) {
            $errors = json_decode($response->getContent(), true);
            $errors = $errors['errors'] ?? [];

            // Check for suspicious patterns
            $suspiciousPatterns = [
                'script' => '/<script>/i',
                'sql' => '/(union|select|insert|delete|drop|alter|exec|execute)/i',
                'xss' => '/(javascript:|onerror|onload)/i',
            ];

            $isSuspicious = false;
            $matchedPatterns = [];

            foreach ($suspiciousPatterns as $type => $pattern) {
                foreach ($request->all() as $key => $value) {
                    if (is_string($value) && preg_match($pattern, $value)) {
                        $isSuspicious = true;
                        $matchedPatterns[] = $type;
                        break;
                    }
                }
            }

            if ($isSuspicious) {
                LogChannelService::logCriticalIncident('potential_injection_attack', [
                    'ip' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'matched_patterns' => $matchedPatterns,
                    'errors' => $errors,
                    'user_agent' => $request->userAgent(),
                    'user_id' => auth()->id(),
                ]);
            } else {
                // Log regular validation failures
                LogChannelService::forwardSecurityEvent('validation_failed', [
                    'ip' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'errors' => $errors,
                    'user_id' => auth()->id(),
                ]);
            }
        }

        return $response;
    }
}
