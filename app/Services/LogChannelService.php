<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\SyslogUdpHandler;
use Monolog\Logger;

/**
 * Centralized logging service for security audit trail
 * Forwards logs to remote syslog server for tamper-proof storage
 */
class LogChannelService
{
    /**
     * Create custom log channel for remote forwarding
     */
    public static function createRemoteChannel(): Logger
    {
        $logger = new Logger('water-pay-security');

        if (config('logging.remote_enabled', false)) {
            $host = config('logging.remote_host', 'localhost');
            $port = config('logging.remote_port', 514);
            $app = config('logging.remote_app_name', 'water-pay');

            try {
                $handler = new SyslogUdpHandler($host, (int) $port, LOG_USER, Logger::DEBUG, true, $app);
                $handler->setFormatter(new JsonFormatter());
                $logger->pushHandler($handler);
            } catch (\Exception $e) {
                // Silently fail if remote syslog is unavailable
            }
        }

        return $logger;
    }

    /**
     * Forward audit log to remote server
     */
    public static function forwardAuditLog(array $logData): void
    {
        if (! config('logging.remote_enabled', false)) {
            return;
        }

        try {
            $logger = self::createRemoteChannel();
            $logger->info('audit_log', $logData);
        } catch (\Exception $e) {
            // Silently fail if remote syslog is unavailable
        }
    }

    /**
     * Forward security event to remote server
     */
    public static function forwardSecurityEvent(string $eventType, array $context): void
    {
        if (! config('logging.remote_enabled', false)) {
            return;
        }

        try {
            $logger = self::createRemoteChannel();
            $logger->warning('security_event', [
                'event_type' => $eventType,
                'timestamp' => now()->toIso8601String(),
                ...$context,
            ]);
        } catch (\Exception $e) {
            // Silently fail if remote syslog is unavailable
        }
    }

    /**
     * Log critical security incident
     */
    public static function logCriticalIncident(string $incident, array $details): void
    {
        // Always log locally
        Log::critical('security_incident', [
            'incident' => $incident,
            ...$details,
        ]);

        // Forward to remote
        self::forwardSecurityEvent('critical_incident', [
            'incident' => $incident,
            'details' => $details,
        ]);
    }
}
