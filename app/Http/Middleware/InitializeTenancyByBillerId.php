<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Tenancy;
use App\Models\Tenant;

class InitializeTenancyByBillerId
{
    public function handle(Request $request, Closure $next)
    {
        // Only initialize tenancy if user is authenticated and has a tenant_id
        if (auth()->check() && auth()->user()->tenant_id) {
            $tenant = Tenant::find(auth()->user()->tenant_id);
            
            if ($tenant) {
                tenancy()->initialize($tenant);
            }
        }

        return $next($request);
    }
}
