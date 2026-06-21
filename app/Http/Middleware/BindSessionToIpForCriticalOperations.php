<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\LogChannelService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Binds critical operations to the original IP address.
 *
 * Prevents session hijacking attacks by requiring that critical operations
 * (user creation, customer creation) originate from the same IP that established
 * the session. If the IP changes, the user must re-authenticate.
 */
class BindSessionToIpForCriticalOperations
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id;
        $currentIp = $request->ip();

        if (! $userId) {
            return $next($request);
        }

        $sessionIp = Session::get('original_ip');

        // Store original IP on first critical operation
        if (! $sessionIp) {
            Session::put('original_ip', $currentIp);
            return $next($request);
        }

        // Check if IP has changed
        if ($sessionIp !== $currentIp) {
            LogChannelService::logCriticalIncident('session_ip_mismatch_critical_operation', [
                'user_id' => $userId,
                'session_ip' => $sessionIp,
                'current_ip' => $currentIp,
                'url' => $request->fullUrl(),
                'user_agent' => $request->userAgent(),
            ]);

            $this->auditService->record([
                'user_id' => $userId,
                'action' => 'session_ip_mismatch_blocked',
                'severity' => 'critical',
                'ip' => $currentIp,
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'session_ip' => $sessionIp,
                    'current_ip' => $currentIp,
                    'url' => $request->fullUrl(),
                ],
            ]);

            // Invalidate session
            Session::flush();
            auth()->logout();

            return redirect()->route('login')->with('error', 'For security reasons, your session has been invalidated due to an IP change. Please login again.');
        }

        return $next($request);
    }
}
