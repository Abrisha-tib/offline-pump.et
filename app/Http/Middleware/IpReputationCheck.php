<?php

namespace App\Http\Middleware;

use App\Services\IpReputationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * IP Reputation Check Middleware
 *
 * Checks IP addresses against reputation lists and violation history
 * to block malicious IPs before they reach the application.
 */
class IpReputationCheck
{
    public function __construct(
        private readonly IpReputationService $ipReputationService,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();

        // Check IP reputation
        $reputationCheck = $this->ipReputationService->checkIp($ip);

        if (!$reputationCheck['allowed']) {
            // Log the blocked request
            \Log::warning('IP blocked by reputation check', [
                'ip' => $ip,
                'reason' => $reputationCheck['reason'],
                'score' => $reputationCheck['score'],
                'path' => $request->path(),
                'method' => $request->method(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Access denied. Your IP has been blocked due to suspicious activity.',
            ], Response::HTTP_FORBIDDEN);
        }

        // Add reputation score to headers for monitoring
        $response = $next($request);
        $response->headers->set('X-IP-Reputation-Score', $reputationCheck['score']);

        return $response;
    }
}
