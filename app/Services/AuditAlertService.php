<?php

namespace App\Services;

use App\Models\AuditAlert;
use App\Models\AuditAlertLog;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Notifications\AuditAlertNotification;

class AuditAlertService
{
    public function checkAlerts(AuditLog $auditLog): void
    {
        $alerts = AuditAlert::query()
            ->where('is_active', true)
            ->get();

        foreach ($alerts as $alert) {
            if ($this->matchesConditions($auditLog, $alert)) {
                $this->triggerAlert($alert, $auditLog);
            }
        }
    }

    protected function matchesConditions(AuditLog $auditLog, AuditAlert $alert): bool
    {
        $conditions = $alert->conditions;

        // Check action match
        if (isset($conditions['action']) && $conditions['action'] !== $auditLog->action) {
            return false;
        }

        // Check severity match
        if (isset($conditions['severity']) && $conditions['severity'] !== $auditLog->severity) {
            return false;
        }

        // Check threshold (e.g., 5 failed logins in 5 minutes)
        if (isset($conditions['threshold']) && isset($conditions['window'])) {
            $windowMinutes = $this->parseWindow($conditions['window']);
            $count = AuditLog::query()
                ->where('action', $auditLog->action)
                ->where('created_at', '>=', now()->subMinutes($windowMinutes))
                ->count();

            if ($count < $conditions['threshold']) {
                return false;
            }
        }

        // Check user match
        if (isset($conditions['user_id']) && $conditions['user_id'] !== $auditLog->user_id) {
            return false;
        }

        return true;
    }

    protected function parseWindow(string $window): int
    {
        // Parse strings like "5 minutes", "1 hour", "24 hours"
        if (preg_match('/(\d+)\s*(minute|hour|day)s?/i', $window, $matches)) {
            $value = (int) $matches[1];
            $unit = strtolower($matches[2]);

            return match ($unit) {
                'minute' => $value,
                'hour' => $value * 60,
                'day' => $value * 60 * 24,
                default => 5,
            };
        }

        return 5; // Default 5 minutes
    }

    protected function triggerAlert(AuditAlert $alert, AuditLog $auditLog): void
    {
        $message = $this->buildAlertMessage($alert, $auditLog);

        // Create alert log
        $alertLog = AuditAlertLog::create([
            'audit_alert_id' => $alert->id,
            'audit_log_id' => $auditLog->id,
            'message' => $message,
            'matched_conditions' => $alert->conditions,
            'notification_sent' => false,
        ]);

        // Update last triggered
        $alert->update(['last_triggered_at' => now()]);

        // Send notifications
        $this->sendNotifications($alert, $alertLog, $auditLog);

        Log::warning('audit_alert_triggered', [
            'alert_id' => $alert->id,
            'alert_name' => $alert->name,
            'audit_log_id' => $auditLog->id,
        ]);
    }

    protected function buildAlertMessage(AuditAlert $alert, AuditLog $auditLog): string
    {
        return sprintf(
            'Alert: %s - Action: %s by %s at %s',
            $alert->name,
            $auditLog->action_label,
            $auditLog->user->name ?? 'system',
            $auditLog->created_at->format('Y-m-d H:i:s')
        );
    }

    protected function sendNotifications(AuditAlert $alert, AuditAlertLog $alertLog, AuditLog $auditLog): void
    {
        try {
            foreach ($alert->notification_channels as $channel) {
                match ($channel) {
                    'email' => $this->sendEmailNotification($alert, $alertLog, $auditLog),
                    'slack' => $this->sendSlackNotification($alert, $alertLog, $auditLog),
                    'database' => $this->sendDatabaseNotification($alert, $alertLog, $auditLog),
                    default => null,
                };
            }

            $alertLog->update(['notification_sent' => true]);
        } catch (\Exception $e) {
            Log::error('Failed to send audit alert notification', [
                'alert_id' => $alert->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function sendEmailNotification(AuditAlert $alert, AuditAlertLog $alertLog, AuditLog $auditLog): void
    {
        // Implement email notification
        // Notification::route('mail', $alert->recipients)->notify(new AuditAlertNotification($alert, $auditLog));
    }

    protected function sendSlackNotification(AuditAlert $alert, AuditAlertLog $alertLog, AuditLog $auditLog): void
    {
        // Implement Slack notification
        // You'll need to configure Slack webhook in config/services.php
    }

    protected function sendDatabaseNotification(AuditAlert $alert, AuditAlertLog $alertLog, AuditLog $auditLog): void
    {
        // Database notifications are already created via AuditAlertLog
    }
}
