<?php

namespace App\Services;

use App\Enums\ChannelType;
use App\Models\Bill;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LedgerService
{
    public const ACCOUNT_AR_WATER = 'AR:WATER';

    public const ACCOUNT_REV_WATER = 'REV:WATER';

    public const ACCOUNT_REV_PENALTY = 'REV:PENALTY';

    public const ACCOUNT_CASH_TELEBIRR = 'CASH:TELEBIRR';

    public const ACCOUNT_CASH_CASH = 'CASH:CASH';

    public const ACCOUNT_CASH_USSD = 'CASH:USSD';

    public const ACCOUNT_CASH_SMS = 'CASH:SMS';

    public const ACCOUNT_AR_MISC = 'AR:MISC';

    public const ACCOUNT_REV_MISC = 'REV:MISC';

    public function recordBillIssuedOrUpdated(Bill $bill, float $previousAmount = 0.0, float $previousPenalty = 0.0): void
    {
        $principalDelta = (float) $bill->amount - (float) $previousAmount;
        $penaltyDelta = (float) $bill->penalty_amount - (float) $previousPenalty;

        if (abs($principalDelta) < 0.0001 && abs($penaltyDelta) < 0.0001) {
            return;
        }

        $batchId = (string) Str::uuid();
        $event = $bill->wasRecentlyCreated ? 'bill.issued' : 'bill.adjusted';

        DB::transaction(function () use ($bill, $principalDelta, $penaltyDelta, $batchId, $event) {
            $occurredAt = now();

            if (abs($principalDelta) >= 0.0001) {
                $this->postBalanced(
                    batchId: $batchId,
                    event: $event,
                    reference: $bill,
                    customerId: $bill->customer_id,
                    billId: $bill->id,
                    paymentId: null,
                    occurredAt: $occurredAt,
                    description: 'Water bill issued/adjusted',
                    debitAccount: self::ACCOUNT_AR_WATER,
                    creditAccount: self::ACCOUNT_REV_WATER,
                    amount: $principalDelta,
                    billerId: Tenant::id(),
                );
            }

            if (abs($penaltyDelta) >= 0.0001) {
                $this->postBalanced(
                    batchId: $batchId,
                    event: $event,
                    reference: $bill,
                    customerId: $bill->customer_id,
                    billId: $bill->id,
                    paymentId: null,
                    occurredAt: $occurredAt,
                    description: 'Penalty applied/adjusted',
                    debitAccount: self::ACCOUNT_AR_WATER,
                    creditAccount: self::ACCOUNT_REV_PENALTY,
                    amount: $penaltyDelta,
                    billerId: Tenant::id(),
                );
            }
        });
    }

    public function recordMiscChargeIssued(\App\Models\MiscCharge $charge): void
    {
        $batchId = (string) Str::uuid();

        DB::transaction(function () use ($charge, $batchId) {
            $this->postBalanced(
                batchId: $batchId,
                event: 'misc_charge.issued',
                reference: $charge,
                customerId: $charge->customer_id,
                billId: null,
                paymentId: null,
                occurredAt: now(),
                description: $charge->description ?? $charge->charge_type?->label() ?? 'Misc charge',
                debitAccount: self::ACCOUNT_AR_MISC,
                creditAccount: self::ACCOUNT_REV_MISC,
                amount: (float) $charge->amount,
                billerId: Tenant::id(),
            );
        });
    }

    public function recordMiscChargePayment(Payment $payment, \App\Models\MiscCharge $charge): void
    {
        $already = LedgerEntry::query()
            ->where('event', 'misc_charge.paid')
            ->where('reference_type', \App\Models\MiscCharge::class)
            ->where('reference_id', $charge->id)
            ->exists();

        if ($already) {
            return;
        }

        $cashAccount = $this->cashAccountForChannel($payment->channel);
        $batchId = (string) Str::uuid();

        DB::transaction(function () use ($payment, $charge, $cashAccount, $batchId) {
            $this->postBalanced(
                batchId: $batchId,
                event: 'misc_charge.paid',
                reference: $charge,
                customerId: $charge->customer_id,
                billId: null,
                paymentId: $payment->id,
                occurredAt: $payment->paid_at ?? now(),
                description: 'Misc charge payment received',
                debitAccount: $cashAccount,
                creditAccount: self::ACCOUNT_AR_MISC,
                amount: (float) $payment->amount_paid,
                billerId: Tenant::id(),
            );
        });
    }

    public function recordPaymentSuccess(Payment $payment): void
    {
        $already = LedgerEntry::query()
            ->where('event', 'payment.success')
            ->where('reference_type', Payment::class)
            ->where('reference_id', $payment->id)
            ->exists();

        if ($already) {
            return;
        }

        $amount = (float) $payment->amount_paid;
        if ($amount <= 0) {
            return;
        }

        $cashAccount = $this->cashAccountForChannel($payment->channel);
        $batchId = (string) Str::uuid();

        DB::transaction(function () use ($payment, $amount, $cashAccount, $batchId) {
            $occurredAt = $payment->paid_at ?? now();

            $this->postBalanced(
                batchId: $batchId,
                event: 'payment.success',
                reference: $payment,
                customerId: $payment->customer_id,
                billId: $payment->bill_id,
                paymentId: $payment->id,
                occurredAt: $occurredAt,
                description: 'Payment received',
                debitAccount: $cashAccount,
                creditAccount: self::ACCOUNT_AR_WATER,
                amount: $amount,
                billerId: Tenant::id(),
            );
        });
    }

    private function cashAccountForChannel(ChannelType|string|null $channel): string
    {
        $value = $channel instanceof ChannelType ? $channel->value : (is_string($channel) ? $channel : null);

        return match ($value) {
            ChannelType::CASH->value => self::ACCOUNT_CASH_CASH,
            ChannelType::USSD->value => self::ACCOUNT_CASH_USSD,
            ChannelType::SMS->value => self::ACCOUNT_CASH_SMS,
            default => self::ACCOUNT_CASH_TELEBIRR,
        };
    }

    private function postBalanced(
        string $batchId,
        string $event,
        object $reference,
        ?int $customerId,
        ?int $billId,
        ?int $paymentId,
        $occurredAt,
        ?string $description,
        string $debitAccount,
        string $creditAccount,
        float $amount,
        ?int $billerId = null,
    ): void {
        $amount = round($amount, 2);
        if (abs($amount) < 0.0001) {
            return;
        }

        if ($amount > 0) {
            $debit = $amount;
            $credit = $amount;
            $debitAcc = $debitAccount;
            $creditAcc = $creditAccount;
        } else {
            $debit = abs($amount);
            $credit = abs($amount);
            $debitAcc = $creditAccount;
            $creditAcc = $debitAccount;
        }

        LedgerEntry::create([
            'biller_id' => $billerId,
            'batch_id' => $batchId,
            'event' => $event,
            'account' => $debitAcc,
            'debit' => $debit,
            'credit' => 0,
            'reference_type' => get_class($reference),
            'reference_id' => $reference->id ?? null,
            'customer_id' => $customerId,
            'payment_id' => $paymentId,
            'bill_id' => $billId,
            'occurred_at' => $occurredAt,
            'description' => $description,
        ]);

        LedgerEntry::create([
            'biller_id' => $billerId,
            'batch_id' => $batchId,
            'event' => $event,
            'account' => $creditAcc,
            'debit' => 0,
            'credit' => $credit,
            'reference_type' => get_class($reference),
            'reference_id' => $reference->id ?? null,
            'customer_id' => $customerId,
            'payment_id' => $paymentId,
            'bill_id' => $billId,
            'occurred_at' => $occurredAt,
            'description' => $description,
        ]);
    }
}
