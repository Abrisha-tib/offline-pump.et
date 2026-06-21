<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\App;

class LocaleController extends Controller
{
    /**
     * Supported locales
     */
    protected array $supportedLocales = ['en', 'am'];

    /**
     * Switch the application locale
     */
    public function switch(Request $request)
    {
        $locale = $request->input('locale');
        
        if (!in_array($locale, $this->supportedLocales, true)) {
            return Redirect::back()->with('error', 'Invalid locale selected');
        }
        
        // Set locale immediately for this request
        App::setLocale($locale);

        // Store in session for persistence (especially for guest users)
        Session::put('locale', $locale);

        // Save to user's personal locale preference if authenticated
        if (auth()->check()) {
            $user = auth()->user();
            $user->update(['locale' => $locale]);
            
            // Also update biller setting for admin users (for tenant default)
            if ($user->biller) {
                // Query BillerSetting directly to ensure it uses the tenant schema
                $billerSetting = \App\Models\BillerSetting::where('tenant_id', $user->biller->id)->first();
                if ($billerSetting) {
                    $billerSetting->update(['locale' => $locale]);
                }
            }
        }

        // Get the appropriate message based on locale
        $message = $locale === 'am'
            ? 'ቋንቋ በተሳካ ሁኔታ ተቀይሯል።'
            : 'Language switched successfully.';

        // Support custom redirect URL (e.g., from login page)
        $redirectUrl = $request->input('redirect');
        if ($redirectUrl) {
            // Validate it's a safe internal URL (starts with app URL)
            $appUrl = config('app.url');
            if (str_starts_with($redirectUrl, $appUrl) || str_starts_with($redirectUrl, '/')) {
                return Redirect::to($redirectUrl)->with('status', $message);
            }
        }

        return Redirect::back()->with('status', $message);
    }

    /**
     * Get supported locales with display names
     */
    public function supportedLocales(): array
    {
        return [
            'en' => ['name' => 'English', 'native' => 'English', 'flag' => '🇬🇧'],
            'am' => ['name' => 'Amharic', 'native' => 'አማርኛ', 'flag' => '🇪🇹'],
        ];
    }
}
