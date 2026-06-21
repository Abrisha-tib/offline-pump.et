<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\IpReputationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to check IP reputation before allowing requests.
 * Blocks requests from IPs with poor reputation or high violation counts.
 */
class CheckIpReputation
{
    public function __construct(
        private readonly IpReputationService $ipReputationService,
        private readonly AuditService $auditService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();

        $reputationCheck = $this->ipReputationService->checkIp($ip);

        if (!$reputationCheck['allowed']) {
            // Log the blocked request
            $this->auditService->record([
                'user_id' => $request->user()?->id,
                'action' => 'ip_reputation_blocked',
                'severity' => 'critical',
                'ip' => $ip,
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'reason' => $reputationCheck['reason'],
                    'reputation_score' => $reputationCheck['score'],
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                ],
            ]);

            // Return 403 with reputation information
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Your IP address has been blocked due to poor reputation.',
                    'error' => 'ip_reputation_blocked',
                    'reason' => $reputationCheck['reason'],
                    'score' => $reputationCheck['score'],
                ], 403);
            }

            return response()->view('errors.403-ip-reputation', [
                'message' => 'Your IP address has been blocked due to poor reputation.',
                'reason' => $reputationCheck['reason'],
                'score' => $reputationCheck['score'],
            ], 403);
        }

        return $next($request);
    }
}
