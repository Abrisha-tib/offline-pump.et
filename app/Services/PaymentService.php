<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(private readonly ReceiptService $receipts) {}

    public function initiate(Bill $bill, array $data): Payment
    {
        return DB::transaction(function () use ($bill, $data) {
            $payment = Payment::create([
                'bill_id' => $bill->id,
                'customer_id' => $bill->customer_id,
                'amount_paid' => $bill->total_amount,
                'channel' => $data['channel'] ?? 'telebirr',
                'status' => PaymentStatus::INITIATED,
                'created_by' => $data['created_by'] ?? null,
            ]);

            Log::info('payment_initiated', ['payment_id' => $payment->id]);

            return $payment;
        });
    }

    public function markSuccess(Payment $payment, string $txnId): Payment
    {
        return DB::transaction(function () use ($payment, $txnId) {
            $payment->update([
                'status' => PaymentStatus::SUCCESS,
                'telebirr_txn_id' => $txnId,
                'paid_at' => now(),
            ]);

            $payment->bill->update(['status' => 'paid']);

            // Auto-generate receipt
            try {
                $this->receipts->createForPayment($payment->fresh());
            } catch (\Throwable $e) {
                Log::warning('receipt_generation_failed', ['payment_id' => $payment->id, 'error' => $e->getMessage()]);
            }

            Log::info('payment_success', ['payment_id' => $payment->id, 'txn' => $txnId]);

            return $payment;
        });
    }

    public function markFailed(Payment $payment, ?string $reason = null): Payment
    {
        $payment->update(['status' => PaymentStatus::FAILED]);
        Log::warning('payment_failed', ['payment_id' => $payment->id, 'reason' => $reason]);

        return $payment;
    }
}
