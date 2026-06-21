<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\IpBanService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to check if the requesting IP is banned.
 * If banned, returns HTTP 403 with a ban information page.
 */
class CheckIpBan
{
    public function __construct(
        private readonly IpBanService $ipBanService,
        private readonly AuditService $auditService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();

        if ($this->ipBanService->isBanned($ip)) {
            $remainingTime = $this->ipBanService->getBanRemainingTime($ip);

            // Log the blocked attempt
            $this->auditService->record([
                'user_id' => $request->user()?->id,
                'action' => 'ip_ban_blocked_request',
                'severity' => 'critical',
                'ip' => $ip,
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'remaining_ban_seconds' => $remainingTime,
                ],
            ]);

            // Return 403 with ban information
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Your IP address has been temporarily banned due to security violations.',
                    'error' => 'ip_banned',
                    'retry_after_seconds' => $remainingTime,
                ], 403);
            }

            return response()->view('errors.403-ip-banned', [
                'message' => 'Your IP address has been temporarily banned due to security violations.',
                'remaining_minutes' => ceil($remainingTime / 60),
            ], 403);
        }

        return $next($request);
    }
}
