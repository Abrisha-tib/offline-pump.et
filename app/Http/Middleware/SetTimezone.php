<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

class SetTimezone
{
    /**
     * Handle an incoming request.
     *
     * Priority:
     * 1. Biller setting timezone (for authenticated admin users)
     * 2. Application default timezone
     */
    public function handle(Request $request, Closure $next): Response
    {
        $timezone = $this->determineTimezone($request);
        
        // Set the timezone for this request
        Config::set('app.timezone', $timezone);
        date_default_timezone_set($timezone);
        
        // Make the current timezone available to views
        view()->share('current_timezone', $timezone);
        
        return $next($request);
    }

    /**
     * Determine the appropriate timezone for the request
     */
    protected function determineTimezone(Request $request): string
    {
        // 1. Check authenticated user's biller setting
        if (auth()->check()) {
            $user = auth()->user();
            
            // For admin users with biller settings
            if ($user->biller) {
                // Query BillerSetting directly to ensure it uses the tenant schema
                $billerSetting = \App\Models\BillerSetting::where('tenant_id', $user->biller->id)->first();
                if ($billerSetting && $this->isValidTimezone($billerSetting->timezone)) {
                    return $billerSetting->timezone;
                }
            }
        }

        // 2. Fall back to application default
        return config('app.timezone', 'Africa/Addis_Ababa');
    }

    /**
     * Check if timezone is valid
     */
    protected function isValidTimezone(?string $timezone): bool
    {
        if (empty($timezone)) {
            return false;
        }

        $validTimezones = [
            'Africa/Addis_Ababa',
            'America/New_York',
            'Europe/London',
        ];

        return in_array($timezone, $validTimezones, true);
    }
}
