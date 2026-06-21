<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to enforce session timeout based on inactivity.
 * Logs users out if they've been inactive for too long.
 */
class EnforceSessionTimeout
{
    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly AuditService $auditService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id;

        if (!$userId) {
            return $next($request);
        }

        // Get the session timeout setting (in minutes)
        $sessionTimeoutMinutes = (int) $this->settingsService->get('SESSION_TIMEOUT_MINUTES', 60);

        // Get current session
        $currentSessionId = Session::getId();
        $session = DB::table('sessions')->where('id', $currentSessionId)->first();

        if (!$session) {
            return $next($request);
        }

        // Calculate inactivity duration
        $lastActivity = $session->last_activity;
        $inactivityMinutes = (time() - $lastActivity) / 60;

        // If session has been inactive longer than timeout, invalidate it
        if ($inactivityMinutes > $sessionTimeoutMinutes) {
            // Log the user out
            Auth::guard()->logout();
            Session::invalidate();
            Session::regenerateToken();

            // Log session timeout
            $this->auditService->record([
                'user_id' => $userId,
                'action' => 'session_timeout_inactivity',
                'severity' => 'warning',
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'inactivity_minutes' => round($inactivityMinutes, 2),
                    'timeout_minutes' => $sessionTimeoutMinutes,
                    'session_id' => $currentSessionId,
                    'url' => $request->fullUrl(),
                ],
            ]);

            // Redirect to login with timeout message
            return redirect()->route('login', ['expired' => 1])->with('error', 'Your session has expired due to inactivity. Please log in again.');
        }

        // Update last activity timestamp
        DB::table('sessions')
            ->where('id', $currentSessionId)
            ->update(['last_activity' => time()]);

        return $next($request);
    }
}
