<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SecurityAlertService
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {}

    public function sendCriticalAlert(string $incidentType, array $details): void
    {
        $tenantId = \App\Support\Tenant::get()?->id ?? null;

        // Use hierarchical settings: tenant override → platform default → ENV fallback
        $alertsEnabled = $this->settingsService->get('SECURITY_ALERTS_ENABLED', $tenantId, false);
        
        if (! $alertsEnabled) {
            return;
        }

        $recipientsString = $this->settingsService->get('SECURITY_ALERT_RECIPIENTS', $tenantId, '');
        $recipients = array_filter(explode(',', $recipientsString));
        
        if (empty($recipients)) {
            return;
        }

        $subject = "[CRITICAL] Security Incident: {$incidentType}";
        
        Log::critical('Security alert triggered', [
            'incident_type' => $incidentType,
            'details' => $details,
            'recipients' => $recipients,
        ]);

        // Send email alerts
        foreach ($recipients as $recipient) {
            try {
                Mail::raw(
                    $this->formatAlertEmail($incidentType, $details),
                    function ($message) use ($recipient, $subject) {
                        $message->to($recipient)
                            ->subject($subject);
                    }
                );
            } catch (\Exception $e) {
                Log::error('Failed to send security alert email', [
                    'recipient' => $recipient,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function formatAlertEmail(string $incidentType, array $details): string
    {
        $message = "CRITICAL SECURITY INCIDENT DETECTED\n\n";
        $message .= "Type: {$incidentType}\n";
        $message .= "Time: " . now()->toIso8601String() . "\n\n";
        
        foreach ($details as $key => $value) {
            $message .= ucfirst($key) . ": " . (is_array($value) ? json_encode($value) : $value) . "\n";
        }
        
        $message .= "\nPlease investigate immediately.\n";
        $message .= "This is an automated alert from the security system.";
        
        return $message;
    }
}
