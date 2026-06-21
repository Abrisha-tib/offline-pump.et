<?php

namespace App\Http\Middleware;

use App\Services\IpBanService;
use App\Services\RuleBasedAnomalyDetectionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to detect anomalies using rule-based logic.
 * No ML required - uses configurable rules for anomaly detection.
 */
class DetectRuleBasedAnomalies
{
    public function __construct(
        private readonly RuleBasedAnomalyDetectionService $anomalyService,
        private readonly IpBanService $ipBanService,
    ) {}

    public function handle(Request $request, Closure $next, string $actionType = 'general'): Response
    {
        if (!config('security.rule_based_anomaly_detection_enabled', true)) {
            return $next($request);
        }

        $anomalyCheck = $this->anomalyService->detectAnomaly($request, $actionType);

        if ($anomalyCheck['is_anomalous']) {
            $userId = $request->user()?->id ?? 'guest';
            $ip = $request->ip();

            // Record the anomaly
            $this->anomalyService->recordAnomaly(
                $request,
                $anomalyCheck['reason'],
                $anomalyCheck['severity'],
                $actionType
            );

            // If severity is critical, record for IP ban tracking
            if ($anomalyCheck['severity'] === 'critical') {
                $this->ipBanService->recordCriticalIncident($ip, "rule_based_anomaly:{$anomalyCheck['reason']}", [
                    'user_id' => $userId,
                    'user_agent' => $request->userAgent(),
                    'url' => $request->fullUrl(),
                    'action_type' => $actionType,
                ]);
            }

            // Return appropriate response based on severity
            if ($anomalyCheck['severity'] === 'critical') {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'message' => 'Suspicious activity detected. Please try again later.',
                        'error' => 'anomaly_detected',
                        'reason' => $anomalyCheck['reason'],
                    ], 429);
                }

                return response()->view('errors.429', [
                    'message' => 'Suspicious activity detected. Please try again later.',
                ], 429);
            }
        }

        return $next($request);
    }
}
