<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Biller;
use App\Services\CacheService;

/**
 * Biller observer — cache invalidation.
 *
 * Note: Schema provisioning is handled by BillerController::provisionTenantSchema()
 * which creates the stancl Tenant record and domain. This observer only handles cache.
 */
class BillerObserver
{
    public function created(Biller $biller): void
    {
        // Schema provisioning is handled by BillerController::provisionTenantSchema()
        // which creates the stancl Tenant record and domain.
    }

    public function updated(Biller $biller): void
    {
        CacheService::forgetBiller($biller->biller_code);
        CacheService::flushBillerSettings($biller->id);
        CacheService::flushDashboard();
    }

    public function deleted(Biller $biller): void
    {
        CacheService::forgetBiller($biller->biller_code);
        CacheService::flushBillerSettings($biller->id);
    }
}
