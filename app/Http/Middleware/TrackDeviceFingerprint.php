<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\DeviceFingerprintService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to track device fingerprints for security monitoring.
 * Detects new devices and suspicious device changes.
 */
class TrackDeviceFingerprint
{
    public function __construct(
        private readonly DeviceFingerprintService $fingerprintService,
        private readonly AuditService $auditService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id;
        
        if (!$userId) {
            return $next($request);
        }

        $fingerprint = $this->fingerprintService->generateFingerprint($request);
        
        // Check if this is a new/suspicious device
        $isNewDevice = $this->fingerprintService->isSuspiciousDevice($fingerprint, $userId);
        
        if ($isNewDevice) {
            // Log new device detection
            $this->auditService->record([
                'user_id' => $userId,
                'action' => 'new_device_detected',
                'severity' => 'warning',
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'device_fingerprint' => $fingerprint,
                    'url' => $request->fullUrl(),
                    'device_count' => $this->fingerprintService->getDeviceCount($userId) + 1,
                ],
            ]);

            // Check if device count exceeds threshold
            $threshold = (int) config('security.max_devices_per_user', 5);
            if ($this->fingerprintService->exceedsDeviceThreshold($userId, $threshold)) {
                // Log critical incident for too many devices
                $this->auditService->record([
                    'user_id' => $userId,
                    'action' => 'excessive_devices_detected',
                    'severity' => 'critical',
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'meta' => [
                        'device_count' => $this->fingerprintService->getDeviceCount($userId),
                        'threshold' => $threshold,
                        'device_fingerprint' => $fingerprint,
                        'url' => $request->fullUrl(),
                    ],
                ]);
            }
        }

        // Register this device for the user
        $this->fingerprintService->registerDevice($fingerprint, $userId);

        return $next($request);
    }
}
