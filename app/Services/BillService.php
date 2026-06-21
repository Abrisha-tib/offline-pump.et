<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Customer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillService
{
    public function assign(Customer $customer, array $data): Bill
    {
        return DB::transaction(function () use ($customer, $data) {
            $billingMonthInput = $data['billing_month'];
            $billingMonth = is_string($billingMonthInput)
                ? (strlen(trim($billingMonthInput)) === 7
                    ? Carbon::createFromFormat('Y-m', trim($billingMonthInput))->startOfMonth()
                    : Carbon::parse(trim($billingMonthInput))->startOfMonth())
                : Carbon::parse($billingMonthInput)->startOfMonth();

            $amount = $data['amount'];
            $penalty = $data['penalty_amount'] ?? 0;

            $bill = Bill::firstOrNew([
                'customer_id' => $customer->id,
                'billing_month' => $billingMonth->toDateString(),
            ]);

            $previousAmount = $bill->exists ? (float) $bill->amount : 0.0;
            $previousPenalty = $bill->exists ? (float) $bill->penalty_amount : 0.0;

            if ($bill->exists && ($bill->status?->value ?? (string) $bill->status) === BillStatus::PAID->value) {
                throw new \RuntimeException('Cannot update a paid bill');
            }

            $bill->fill([
                'amount' => $amount,
                'penalty_amount' => $penalty,
                'total_amount' => $amount + $penalty,
                'due_date' => $data['due_date'] ?? null,
                'issued_by' => $data['issued_by'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if (! $bill->exists && ! $bill->status) {
                $bill->status = BillStatus::PENDING;
            }

            $bill->save();

            app(LedgerService::class)->recordBillIssuedOrUpdated(
                bill: $bill,
                previousAmount: $previousAmount,
                previousPenalty: $previousPenalty
            );

            Log::info('bill_assigned', ['bill_id' => $bill->id, 'customer_id' => $customer->id]);

            return $bill;
        });
    }

    public function applyPenalty(Bill $bill, float $penalty): Bill
    {
        $previousAmount = (float) $bill->amount;
        $previousPenalty = (float) ($bill->penalty_amount ?? 0);

        $bill->penalty_amount = $penalty;
        $bill->total_amount = $bill->amount + $penalty;
        $bill->save();

        app(LedgerService::class)->recordBillIssuedOrUpdated(
            bill: $bill,
            previousAmount: $previousAmount,
            previousPenalty: $previousPenalty
        );

        Log::info('bill_penalty_applied', ['bill_id' => $bill->id, 'penalty' => $penalty]);

        return $bill;
    }

    public function update(Bill $bill, array $data): Bill
    {
        $bill->update($data);
        Log::info('bill_updated', ['bill_id' => $bill->id]);

        return $bill;
    }

    public function delete(Bill $bill): void
    {
        $bill->delete();
        Log::info('bill_deleted', ['bill_id' => $bill->id]);
    }
}
