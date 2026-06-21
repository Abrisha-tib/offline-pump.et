<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Available locales for the application
     */
    protected array $supportedLocales = ['en', 'am'];

    /**
     * Default locale
     */
    protected string $defaultLocale = 'en';

    /**
     * Handle an incoming request.
     *
     * Priority:
     * 1. Session locale (if user switched via UI)
     * 2. Biller setting locale (for authenticated admin users)
     * 3. Browser preferred language
     * 4. Application default
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->determineLocale($request);
        
        App::setLocale($locale);
        
        // Set locale direction for RTL support
        $direction = $this->isRtl($locale) ? 'rtl' : 'ltr';
        view()->share('locale_direction', $direction);
        view()->share('current_locale', $locale);
        
        return $next($request);
    }

    /**
     * Determine the appropriate locale for the request
     */
    protected function determineLocale(Request $request): string
    {
        // 1. Check session locale (user switched via UI) - HIGHEST PRIORITY
        if (Session::has('locale')) {
            $sessionLocale = Session::get('locale');
            if ($this->isValidLocale($sessionLocale)) {
                return $sessionLocale;
            }
        }

        // 2. Check user's personal locale preference (if authenticated)
        if (auth()->check()) {
            $user = auth()->user();
            
            // User's personal locale preference
            if ($user->locale && $this->isValidLocale($user->locale)) {
                return $user->locale;
            }
            
            // For users with biller, check biller setting as fallback
            if ($user->biller) {
                // Query BillerSetting directly to ensure it uses the tenant schema
                $billerSetting = \App\Models\BillerSetting::where('tenant_id', $user->biller->id)->first();
                if ($billerSetting && $this->isValidLocale($billerSetting->locale)) {
                    return $billerSetting->locale;
                }
            }
        }

        // 3. Check browser preferred language
        $browserLocale = $this->getBrowserLocale($request);
        if ($browserLocale && $this->isValidLocale($browserLocale)) {
            return $browserLocale;
        }

        // 4. Fall back to default
        return $this->defaultLocale;
    }

    /**
     * Check if locale is supported
     */
    protected function isValidLocale(string $locale): bool
    {
        return in_array($locale, $this->supportedLocales, true);
    }

    /**
     * Get locale from browser Accept-Language header
     */
    protected function getBrowserLocale(Request $request): ?string
    {
        $acceptLanguage = $request->header('Accept-Language');
        
        if (empty($acceptLanguage)) {
            return null;
        }

        // Parse Accept-Language header
        $languages = [];
        $languageRanges = explode(',', $acceptLanguage);
        
        foreach ($languageRanges as $range) {
            $parts = explode(';q=', $range);
            $lang = strtolower(trim($parts[0]));
            $q = isset($parts[1]) ? (float) trim($parts[1]) : 1.0;
            $languages[$lang] = $q;
        }
        
        arsort($languages);
        
        foreach ($languages as $lang => $q) {
            // Extract primary language code (e.g., 'am' from 'am-ET')
            $primaryLang = explode('-', $lang)[0];
            
            if ($this->isValidLocale($primaryLang)) {
                return $primaryLang;
            }
        }
        
        return null;
    }

    /**
     * Check if locale uses RTL direction
     */
    protected function isRtl(string $locale): bool
    {
        // Amharic (Ge'ez script) is LTR, not RTL
        // Only Arabic, Hebrew, Persian, Urdu, etc. are RTL
        $rtlLocales = ['ar', 'he', 'fa', 'ur', 'yi'];
        return in_array($locale, $rtlLocales, true);
    }
}
