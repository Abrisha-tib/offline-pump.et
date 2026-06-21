<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to enforce concurrent session limits per user.
 * Prevents users from having too many active sessions across devices.
 */
class EnforceConcurrentSessionLimit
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

        // Get the maximum concurrent sessions setting
        $maxConcurrentSessions = (int) $this->settingsService->get('SESSION_MAX_CONCURRENT', 3);

        // Get current session ID
        $currentSessionId = Session::getId();

        // Count active sessions for this user (excluding current session)
        $activeSessionCount = DB::table('sessions')
            ->where('user_id', $userId)
            ->where('id', '!=', $currentSessionId)
            ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime', 120))->timestamp)
            ->count();

        // If user exceeds the limit, invalidate oldest sessions
        if ($activeSessionCount >= $maxConcurrentSessions) {
            $sessionsToInvalidate = $activeSessionCount - $maxConcurrentSessions + 1;

            $invalidatedSessions = DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime', 120))->timestamp)
                ->orderBy('last_activity', 'asc')
                ->limit($sessionsToInvalidate)
                ->pluck('id');

            if ($invalidatedSessions->isNotEmpty()) {
                DB::table('sessions')
                    ->whereIn('id', $invalidatedSessions)
                    ->delete();

                // Log session invalidation
                $this->auditService->record([
                    'user_id' => $userId,
                    'action' => 'sessions_invalidated_concurrent_limit',
                    'severity' => 'warning',
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'meta' => [
                        'invalidated_sessions' => $invalidatedSessions->count(),
                        'max_concurrent_sessions' => $maxConcurrentSessions,
                        'current_session_id' => $currentSessionId,
                        'url' => $request->fullUrl(),
                    ],
                ]);
            }
        }

        return $next($request);
    }
}
