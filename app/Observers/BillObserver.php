<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Bill;
use App\Services\CacheService;
use App\Services\NotificationService;

/**
 * Bill observer for cache invalidation
 */
class BillObserver
{
    public function created(Bill $bill): void
    {
        $this->invalidateDashboard();
        CacheService::flushBillList();

        if ($bill->customer_id) {
            CacheService::flushBillInquiry((int) $bill->customer_id);
        }

        // Send SMS notification to customer
        // Queue this to avoid blocking the request
        dispatch(function () use ($bill) {
            $notificationService = app(NotificationService::class);
            $notificationService->sendBillNotification($bill);
        })->afterResponse();
    }

    public function updated(Bill $bill): void
    {
        $this->invalidateDashboard();
        CacheService::flushBillList();

        // Invalidate bill inquiry when bill status changes (e.g., to paid)
        if ($bill->wasChanged('status') || $bill->wasChanged('amount')) {
            if ($bill->customer_id) {
                CacheService::flushBillInquiry((int) $bill->customer_id);
            }
        }
    }

    public function deleted(Bill $bill): void
    {
        $this->invalidateDashboard();
        CacheService::flushBillList();

        if ($bill->customer_id) {
            CacheService::flushBillInquiry((int) $bill->customer_id);
        }
    }

    private function invalidateDashboard(): void
    {
        CacheService::flushDashboard();
    }
}
