<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\DeviceFingerprintService;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to invalidate existing sessions when a new device is detected.
 * Provides security by preventing session hijacking from unknown devices.
 */
class InvalidateSessionsOnNewDevice
{
    public function __construct(
        private readonly DeviceFingerprintService $fingerprintService,
        private readonly AuditService $auditService,
        private readonly SettingsService $settingsService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id;

        if (!$userId) {
            return $next($request);
        }

        // Check if device tracking is enabled
        $deviceTrackingEnabled = (bool) $this->settingsService->get('DEVICE_TRACKING_ENABLED', true);
        if (!$deviceTrackingEnabled) {
            return $next($request);
        }

        $fingerprint = $this->fingerprintService->generateFingerprint($request);
        $currentSessionId = Session::getId();

        // Check if this is a new device
        $isNewDevice = $this->fingerprintService->isSuspiciousDevice($fingerprint, $userId);

        if ($isNewDevice) {
            // Invalidate all other sessions for this user
            $invalidatedSessions = DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->pluck('id');

            if ($invalidatedSessions->isNotEmpty()) {
                DB::table('sessions')
                    ->whereIn('id', $invalidatedSessions)
                    ->delete();

                // Log session invalidation
                $this->auditService->record([
                    'user_id' => $userId,
                    'action' => 'sessions_invalidated_new_device',
                    'severity' => 'warning',
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'meta' => [
                        'invalidated_sessions' => $invalidatedSessions->count(),
                        'device_fingerprint' => $fingerprint,
                        'current_session_id' => $currentSessionId,
                        'url' => $request->fullUrl(),
                    ],
                ]);
            }

            // Register this device
            $this->fingerprintService->registerDevice($fingerprint, $userId);
        }

        return $next($request);
    }
}
