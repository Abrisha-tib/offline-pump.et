<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\BillerSetting;
use App\Services\CacheService;

/**
 * BillerSetting observer for cache invalidation
 */
class BillerSettingObserver
{
    public function saved(BillerSetting $setting): void
    {
        // Invalidate biller settings cache when settings change
        CacheService::flushBillerSettings($setting->tenant_id);
    }

    public function updated(BillerSetting $setting): void
    {
        CacheService::flushBillerSettings($setting->tenant_id);
    }

    public function deleted(BillerSetting $setting): void
    {
        CacheService::flushBillerSettings($setting->tenant_id);
    }
}
