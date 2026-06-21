<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generic MFA middleware that checks if MFA is required and verified.
 * Replaces the super-admin specific MFA middleware.
 */
class RequireMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // Allow MFA routes to pass through without redirecting
        $mfaRoutes = ['mfa.setup', 'mfa.qr', 'mfa.confirm', 'mfa.confirm.get', 'mfa.recovery', 'mfa.verify', 'mfa.verify.submit', 'super.mfa.setup', 'super.mfa.qr', 'super.mfa.confirm', 'super.mfa.confirm.get', 'super.mfa.recovery', 'super.mfa.verify', 'super.mfa.verify.submit'];
        $currentRoute = $request->route()?->getName();

        if (in_array($currentRoute, $mfaRoutes)) {
            return $next($request);
        }

        // Check if MFA is required for this user
        if (!$user->requiresMfa()) {
            return $next($request);
        }

        // Check if MFA is configured for this user
        if (!$user->hasMfaConfigured()) {
            // Redirect to MFA setup
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'MFA setup required',
                    'error' => 'mfa_setup_required',
                ], 403);
            }

            return redirect()->route('mfa.setup');
        }

        // Check if MFA is verified for this session
        if (!Session::get('mfa_verified')) {
            // Redirect to MFA verification
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'MFA verification required',
                    'error' => 'mfa_verification_required',
                ], 403);
            }

            return redirect()->route('mfa.verify');
        }

        return $next($request);
    }
}
