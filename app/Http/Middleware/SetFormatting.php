<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetFormatting
{
    /**
     * Handle an incoming request.
     * Shares date format and currency display settings with all views.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $settings = $this->getSettings();
        
        // Share settings with all views
        View::share('date_format', $settings['date_format']);
        View::share('currency_display', $settings['currency_display']);
        View::share('currency_symbol', $this->getCurrencySymbol($settings['currency_display']));
        
        return $next($request);
    }

    /**
     * Get formatting settings from biller settings or defaults
     */
    protected function getSettings(): array
    {
        $defaultSettings = [
            'date_format' => 'd/m/Y',
            'currency_display' => 'code',
        ];

        if (auth()->check()) {
            $user = auth()->user();
            
            if ($user->biller) {
                // Query BillerSetting directly to ensure it uses the tenant schema
                $billerSetting = \App\Models\BillerSetting::where('tenant_id', $user->biller->id)->first();
                if ($billerSetting) {
                    return [
                        'date_format' => $billerSetting->date_format ?? $defaultSettings['date_format'],
                        'currency_display' => $billerSetting->currency_display ?? $defaultSettings['currency_display'],
                    ];
                }
            }
        }

        return $defaultSettings;
    }

    /**
     * Get currency symbol based on display type and locale
     */
    protected function getCurrencySymbol(string $display): string
    {
        $locale = app()->getLocale();
        
        return match($display) {
            'code' => $locale === 'am' ? 'ኢትብ' : 'ETB',
            'name' => $locale === 'am' ? 'ብር' : 'Birr',
            default => $locale === 'am' ? 'ኢትብ' : 'ETB',
        };
    }
}
