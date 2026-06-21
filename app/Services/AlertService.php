<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Real-time alert service for security events
 * Sends notifications for critical security incidents
 */
class AlertService
{
    /**
     * Send alert for critical security incident
     */
    public static function sendCriticalAlert(string $incident, array $details): void
    {
        // Log critical incident
        Log::critical('security_alert', [
            'incident' => $incident,
            ...$details,
        ]);

        // Forward to remote log server
        LogChannelService::logCriticalIncident($incident, $details);

        // Send email notification to super admins
        self::notifySuperAdmins($incident, $details);

        // TODO: Integrate with Slack, Discord, or PagerDuty for real-time alerts
    }

    /**
     * Notify super admins of security incident
     */
    private static function notifySuperAdmins(string $incident, array $details): void
    {
        try {
            $superAdmins = User::role('super-admin')->get();

            foreach ($superAdmins as $admin) {
                // Skip if admin has no email
                if (! $admin->email) {
                    continue;
                }

                // TODO: Implement email notification
                // Mail::to($admin->email)->send(new SecurityAlertMail($incident, $details));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send security alert to admins', [
                'error' => $e->getMessage(),
                'incident' => $incident,
            ]);
        }
    }

    /**
     * Check audit log for suspicious patterns
     */
    public static function checkSuspiciousPatterns(AuditLog $log): void
    {
        // Multiple failed logins from same IP
        if ($log->action === 'auth.login_failed') {
            $recentFailures = AuditLog::where('action', 'auth.login_failed')
                ->where('ip', $log->ip)
                ->where('created_at', '>', now()->subMinutes(15))
                ->count();

            if ($recentFailures >= 5) {
                self::sendCriticalAlert('brute_force_detected', [
                    'ip' => $log->ip,
                    'attempts' => $recentFailures,
                    'timeframe' => '15 minutes',
                    'user_agent' => $log->user_agent,
                ]);
            }
        }

        // Unauthorized tenant access attempts
        if ($log->action === 'auth.unauthorized_tenant') {
            $recentAttempts = AuditLog::where('action', 'auth.unauthorized_tenant')
                ->where('ip', $log->ip)
                ->where('created_at', '>', now()->subMinutes(10))
                ->count();

            if ($recentAttempts >= 3) {
                self::sendCriticalAlert('unauthorized_tenant_access', [
                    'ip' => $log->ip,
                    'attempts' => $recentAttempts,
                    'timeframe' => '10 minutes',
                    'user_agent' => $log->user_agent,
                ]);
            }
        }

        // Privilege escalation attempts
        if ($log->action === 'user.role_changed') {
            $meta = $log->meta ?? [];
            if (isset($meta['to']) && in_array($meta['to'], ['super-admin', 'admin'])) {
                self::sendCriticalAlert('privilege_escalation', [
                    'user_id' => $log->user_id,
                    'new_role' => $meta['to'],
                    'changed_by' => auth()->id(),
                    'ip' => $log->ip,
                ]);
            }
        }

        // MFA disabled
        if ($log->action === 'user.mfa_disabled') {
            self::sendCriticalAlert('mfa_disabled', [
                'user_id' => $log->user_id,
                'disabled_by' => auth()->id(),
                'ip' => $log->ip,
            ]);
        }
    }
}
