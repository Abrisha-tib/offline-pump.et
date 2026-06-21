<?php

namespace App\Services;

use App\Enums\ChannelType;
use App\Enums\PaymentStatus;
use App\Models\MiscCharge;
use App\Models\Payment;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MiscChargeService
{
    public function __construct(
        private readonly TelebirrService $telebirr,
        private readonly LedgerService   $ledger,
    ) {}

    /**
     * Create a new miscellaneous charge and record it in the ledger.
     */
    public function create(array $data, int $issuedBy): MiscCharge
    {
        return DB::transaction(function () use ($data, $issuedBy) {
            $charge = MiscCharge::create([
                'customer_id' => $data['customer_id'],
                'charge_code' => MiscCharge::generateCode(Tenant::id()),
                'charge_type' => $data['charge_type'],
                'description' => $data['description'] ?? null,
                'amount'      => $data['amount'],
                'status'      => MiscCharge::STATUS_PENDING,
                'charged_by'  => $issuedBy,
            ]);

            $this->ledger->recordMiscChargeIssued($charge);

            Log::info('misc_charge.created', [
                'charge_id'   => $charge->id,
                'charge_code' => $charge->charge_code,
                'customer_id' => $charge->customer_id,
                'amount'      => $charge->amount,
            ]);

            return $charge;
        });
    }

    /**
     * Initiate a Telebirr payment for a miscellaneous charge.
     * Returns the raw request string for the mobile SDK.
     *
     * The merch_order_id is "CHG-{charge_id}" so the webhook can distinguish
     * charge payments from regular bill payments.
     */
    public function initiatePayment(MiscCharge $charge, int $createdBy): array
    {
        if (! $charge->isPending()) {
            throw new \RuntimeException("Charge {$charge->charge_code} is not pending.");
        }

        return DB::transaction(function () use ($charge, $createdBy) {
            // Create a pending Payment record first so we have an ID
            $payment = Payment::create([
                'charge_id'   => $charge->id,
                'customer_id' => $charge->customer_id,
                'bill_id'     => null,
                'amount_paid' => $charge->amount,
                'channel'     => ChannelType::TELEBIRR,
                'status'      => PaymentStatus::INITIATED,
                'created_by'  => $createdBy,
            ]);

            $token = $this->telebirr->fetchFabricToken();

            $safeTitle = preg_replace('/[^A-Za-z0-9 ]/', '', 
                ($charge->charge_type?->label() ?? 'Charge') . ' ' . $charge->charge_code
            );

            $preOrderResp = $this->telebirr->createPreOrder($token, [
                'merch_order_id' => 'CHG' . $charge->id,
                'title'          => $safeTitle,
                'total_amount'   => (float) $charge->amount,
            ]);

            $prepayId  = $preOrderResp['data']['prepay_id'] ?? ($preOrderResp['prepay_id'] ?? null);
            if (! $prepayId) {
                throw new \RuntimeException('Telebirr did not return a prepay_id for charge ' . $charge->charge_code);
            }

            $rawRequest = $this->telebirr->buildRawRequest($prepayId);

            Log::info('misc_charge.payment_initiated', [
                'charge_id'  => $charge->id,
                'payment_id' => $payment->id,
                'prepay_id'  => $prepayId,
            ]);

            return [
                'payment'     => $payment,
                'raw_request' => $rawRequest,
                'prepay_id'   => $prepayId,
            ];
        });
    }

    /**
     * Cancel a pending charge.
     */
    public function cancel(MiscCharge $charge, ?string $reason = null, ?int $voidedBy = null): void
    {
        if (! $charge->isPending()) {
            throw new \RuntimeException("Only pending charges can be cancelled.");
        }

        $charge->update([
            'status' => MiscCharge::STATUS_CANCELLED,
            'voided_at' => now(),
            'voided_by' => $voidedBy,
            'void_reason' => $reason,
        ]);

        Log::info('misc_charge.cancelled', ['charge_id' => $charge->id, 'reason' => $reason, 'voided_by' => $voidedBy]);
    }
}
