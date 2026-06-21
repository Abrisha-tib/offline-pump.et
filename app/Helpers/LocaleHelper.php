<?php

namespace App\Helpers;

use Carbon\Carbon;
use Illuminate\Support\Number;

class LocaleHelper
{
    /**
     * Ethiopian month names in Amharic
     */
    protected static array $ethiopianMonths = [
        'መስከረም',  // Meskerem
        'ጥቅምት',    // Tikimt
        'ህዳር',     // Hidar
        'ታህሳስ',    // Tahsas
        'ጥር',      // Tir
        'የካቲት',    // Yekatit
        'መጋቢት',    // Megabit
        'ሚያዚያ',    // Miazia
        'ግንቦት',    // Ginbot
        'ሰኔ',      // Sene
        'ሐምሌ',     // Hamle
        'ነሐሴ',     // Nehase
        'ጳጉሜን',    // Pagumen
    ];

    /**
     * Ethiopian month names in English
     */
    protected static array $ethiopianMonthsEnglish = [
        'Meskerem',
        'Tikimt',
        'Hidar',
        'Tahsas',
        'Tir',
        'Yekatit',
        'Megabit',
        'Miazia',
        'Ginbot',
        'Sene',
        'Hamle',
        'Nehase',
        'Pagumen',
    ];

    /**
     * Format a date according to locale settings
     */
    public static function formatDate($date, ?string $format = null): string
    {
        if (!$date) {
            return '-';
        }

        $date = $date instanceof Carbon ? $date : Carbon::parse($date);
        $locale = app()->getLocale();

        if ($format) {
            return $date->translatedFormat($format);
        }

        // Get biller setting for date format if available
        $dateFormat = 'd/m/Y';
        if (auth()->check() && auth()->user()->biller?->setting) {
            $dateFormat = auth()->user()->biller->setting->date_format ?? 'd/m/Y';
        }

        if ($locale === 'am') {
            // Use Ethiopian date format in Amharic
            return self::toEthiopianDate($date);
        }

        return $date->format($dateFormat);
    }

    /**
     * Format currency according to locale
     */
    public static function formatCurrency(float $amount, ?string $currency = null): string
    {
        $locale = app()->getLocale();
        $currency = $currency ?? 'ETB';

        // Get display preference - default to 'code' to match settings dropdown
        $display = 'code';
        
        // Try to get from shared view variable (set by SetFormatting middleware)
        if (view()->exists('components.formatting')) {
            $view = view('components.formatting', ['action' => 'currency', 'value' => $amount]);
            // This won't work directly, so check the shared variable
        }
        
        // Check shared view variable first
        $sharedDisplay = view()->shared('currency_display', null);
        if ($sharedDisplay) {
            $display = $sharedDisplay;
        }
        
        // Fallback to checking the relationship
        if (auth()->check() && auth()->user()->biller?->setting) {
            $display = auth()->user()->biller->setting->currency_display ?? $display;
        }

        if ($locale === 'am') {
            return self::formatEthiopianCurrency($amount, $display);
        }

        return match ($display) {
            'symbol' => 'ETB ' . Number::format($amount, 2),
            'code' => $currency . ' ' . Number::format($amount, 2),
            'name' => Number::format($amount, 2) . ' Birr',
            default => $currency . ' ' . Number::format($amount, 2),
        };
    }

    /**
     * Format number according to locale
     */
    public static function formatNumber(float $number, int $decimals = 0): string
    {
        $locale = app()->getLocale();

        if ($locale === 'am') {
            // Use Western numerals but with Amharic locale formatting
            return Number::format($number, $decimals);
        }

        return Number::format($number, $decimals);
    }

    /**
     * Format a number as a percentage
     */
    public static function formatPercent(float $number, int $decimals = 2): string
    {
        $locale = app()->getLocale();

        if ($locale === 'am') {
            return Number::format($number, $decimals) . '%';
        }

        return Number::percentage($number, $decimals);
    }

    /**
     * Convert Gregorian date to Ethiopian calendar (simplified)
     */
    public static function toEthiopianDate(Carbon $gregorianDate): string
    {
        // This is a simplified conversion. For production, consider using a proper
        // Ethiopian calendar library
        $year = $gregorianDate->year;
        $month = $gregorianDate->month;
        $day = $gregorianDate->day;

        // Rough conversion (Ethiopian calendar is ~7-8 years behind, with different month structure)
        // For accurate conversion, use a library like 'andegna/calender'
        $ethiopianYear = $year - 8;
        
        // Get month name
        $monthIndex = $month - 1;
        $monthName = self::$ethiopianMonths[$monthIndex] ?? $gregorianDate->translatedFormat('F');

        return sprintf('%d/%s/%d', $day, $monthName, $ethiopianYear);
    }

    /**
     * Format Ethiopian currency
     */
    protected static function formatEthiopianCurrency(float $amount, string $display): string
    {
        $formatted = Number::format($amount, 2);

        return match ($display) {
            'symbol' => 'ብር ' . $formatted,
            'code' => 'ኢትብ ' . $formatted,
            'name' => $formatted . ' ብር',
            default => 'ብር ' . $formatted,
        };
    }

    /**
     * Get localized month names
     */
    public static function getMonths(): array
    {
        $locale = app()->getLocale();
        
        if ($locale === 'am') {
            return self::$ethiopianMonths;
        }

        return [
            'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'
        ];
    }

    /**
     * Get current locale display name
     */
    public static function getLocaleDisplayName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        
        return match ($locale) {
            'en' => 'English',
            'am' => 'አማርኛ',
            default => $locale,
        };
    }

    /**
     * Get all supported locales
     */
    public static function getSupportedLocales(): array
    {
        return [
            'en' => ['name' => 'English', 'native' => 'English', 'flag' => '🇬🇧', 'rtl' => false],
            'am' => ['name' => 'Amharic', 'native' => 'አማርኛ', 'flag' => '🇪🇹', 'rtl' => false],
        ];
    }

    /**
     * Format a datetime with locale
     */
    public static function formatDateTime($datetime, ?string $format = null): string
    {
        if (!$datetime) {
            return '-';
        }

        $datetime = $datetime instanceof Carbon ? $datetime : Carbon::parse($datetime);
        $locale = app()->getLocale();

        if ($locale === 'am') {
            return self::toEthiopianDate($datetime) . ' ' . $datetime->format('H:i');
        }

        $format = $format ?? 'd/m/Y H:i';
        return $datetime->format($format);
    }

    /**
     * Get localized relative time (e.g., "2 hours ago")
     */
    public static function relativeTime($datetime): string
    {
        if (!$datetime) {
            return '-';
        }

        $datetime = $datetime instanceof Carbon ? $datetime : Carbon::parse($datetime);
        $locale = app()->getLocale();

        if ($locale === 'am') {
            return $datetime->diffForHumans();
        }

        return $datetime->diffForHumans();
    }
}
