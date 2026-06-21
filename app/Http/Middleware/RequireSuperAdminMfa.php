<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSuperAdminMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole('super-admin')) {
            return $next($request);
        }

        $isMfaRoute  = $request->routeIs('super.mfa.*');
        $isLoginRoute = $request->routeIs('super.login', 'super.login.submit');

        if ($isLoginRoute) {
            return $next($request);
        }

        if ($isMfaRoute) {
            // MFA setup/enrollment routes are always accessible
            if (! $user->mfa_enabled || ! $user->mfa_confirmed_at) {
                return $next($request);
            }

            // All MFA routes are accessible (verify, setup, recovery, etc.)
            return $next($request);
        }

        // For all other super-admin routes, enforce MFA
        if (! $user->mfa_enabled || ! $user->mfa_confirmed_at) {
            return redirect()->route('super.mfa.setup');
        }

        if (! $request->session()->get('super_mfa_passed')) {
            return redirect()->route('super.mfa.verify');
        }

        return $next($request);
    }
}
