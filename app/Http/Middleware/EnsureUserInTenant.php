<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserInTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $biller = Tenant::get();

        if (! $biller) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if ($user->hasRole('super-admin')) {
            return $next($request);
        }

        // Users carry tenant_id in the public.users table.
        // This check ensures a user from biller A cannot access biller B's schema.
        if ((int) $user->tenant_id !== (int) $biller->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(403);
        }

        return $next($request);
    }
}
