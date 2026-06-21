<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;

class AuditService
{
    public function record(array $data): AuditLog
    {
        // Determine severity based on action
        $severity = $this->determineSeverity($data['action'] ?? 'unknown');

        // Extract device and location info
        $request = request();
        $deviceInfo = $this->extractDeviceInfo($request);
        $geolocation = $this->extractGeolocation($request);

        $log = AuditLog::create([
            'user_id' => $data['user_id'] ?? null,
            'action' => $data['action'] ?? 'unknown',
            'severity' => $data['severity'] ?? $severity,
            'session_id' => $data['session_id'] ?? session()->getId(),
            'auditable_type' => $data['auditable_type'] ?? null,
            'auditable_id' => $data['auditable_id'] ?? null,
            'ip' => $data['ip'] ?? $request?->ip(),
            'user_agent' => $data['user_agent'] ?? $request?->userAgent(),
            'geolocation' => $geolocation,
            'device_info' => $deviceInfo,
            'meta' => $data['meta'] ?? null,
        ]);

        // Generate integrity checksum
        $log->update(['checksum' => $log->generateChecksum()]);

        // Forward to remote log server for tamper-proof storage
        LogChannelService::forwardAuditLog([
            'id' => $log->id,
            'user_id' => $log->user_id,
            'action' => $log->action,
            'severity' => $log->severity,
            'ip' => $log->ip,
            'created_at' => $log->created_at->toIso8601String(),
        ]);

        Log::info('audit_log_recorded', [
            'id' => $log->id,
            'action' => $log->action,
            'severity' => $log->severity,
        ]);

        // Check for alerts
        $this->checkAlerts($log);

        return $log;
    }

    protected function determineSeverity(string $action): string
    {
        $criticalActions = [
            'auth.login_failed',
            'auth.unauthorized_tenant',
            'user.deleted',
            'biller.deleted',
            'config.updated',
        ];

        $highActions = [
            'user.role_changed',
            'user.password_changed',
            'user.mfa_disabled',
            'bill.deleted',
            'customer.deleted',
            'payment.status_changed',
        ];

        $mediumActions = [
            'user.created',
            'user.updated',
            'bill.created',
            'bill.status_changed',
            'customer.created',
            'customer.updated',
        ];

        if (in_array($action, $criticalActions)) {
            return 'critical';
        }

        if (in_array($action, $highActions)) {
            return 'high';
        }

        if (in_array($action, $mediumActions)) {
            return 'medium';
        }

        return 'low';
    }

    protected function extractDeviceInfo(?Request $request): ?array
    {
        if (!$request) {
            return null;
        }

        try {
            $agent = new Agent();
            $agent->setUserAgent($request->userAgent());

            return [
                'browser' => $agent->browser(),
                'browser_version' => $agent->version($agent->browser()),
                'platform' => $agent->platform(),
                'platform_version' => $agent->version($agent->platform()),
                'device' => $agent->device(),
                'is_mobile' => $agent->isMobile(),
                'is_tablet' => $agent->isTablet(),
                'is_desktop' => $agent->isDesktop(),
                'is_robot' => $agent->isRobot(),
            ];
        } catch (\Exception $e) {
            Log::warning('Failed to extract device info', ['error' => $e->getMessage()]);
            return null;
        }
    }

    protected function extractGeolocation(?Request $request): ?array
    {
        if (!$request) {
            return null;
        }

        // Basic geolocation - can be enhanced with GeoIP service
        $ip = $request->ip();
        
        // Placeholder for GeoIP integration
        // You can integrate with services like MaxMind, ipapi.co, etc.
        return [
            'ip' => $ip,
            // 'country' => null,
            // 'city' => null,
            // 'latitude' => null,
            // 'longitude' => null,
        ];
    }

    protected function checkAlerts(AuditLog $log): void
    {
        // Check for suspicious patterns
        AlertService::checkSuspiciousPatterns($log);

        // Dispatch event for other listeners
        try {
            event(new \App\Events\AuditLogCreated($log));
        } catch (\Exception $e) {
            Log::warning('Failed to dispatch audit log event', ['error' => $e->getMessage()]);
        }
    }
}
