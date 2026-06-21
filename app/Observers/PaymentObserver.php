<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Payment;
use App\Services\CacheService;

/**
 * Payment observer for cache invalidation
 */
class PaymentObserver
{
    public function created(Payment $payment): void
    {
        $this->invalidateDashboard();

        // Invalidate bill inquiry cache when payment created
        if ($payment->customer_id) {
            CacheService::flushBillInquiry($payment->customer_id);
        }
    }

    public function updated(Payment $payment): void
    {
        $this->invalidateDashboard();

        // Invalidate related bill inquiry when payment status changes
        if ($payment->wasChanged('status') || $payment->wasChanged('paid_at')) {
            if ($payment->customer_id) {
                CacheService::flushBillInquiry($payment->customer_id);
            }
        }
    }

    public function deleted(Payment $payment): void
    {
        $this->invalidateDashboard();
    }

    private function invalidateDashboard(): void
    {
        CacheService::flushDashboard();
    }
}
