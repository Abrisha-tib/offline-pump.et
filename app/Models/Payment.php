<?php

namespace App\Models;

use App\Enums\ChannelType;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Payment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'bill_id',
        'charge_id',
        'customer_id',
        'telebirr_txn_id',
        'amount_paid',
        'channel',
        'status',
        'paid_at',
        'receipt_number',
        'raw_payload',
        'created_by',
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'paid_at' => 'datetime',
        'status' => PaymentStatus::class,
        'channel' => ChannelType::class,
        'raw_payload' => 'encrypted:array',
        'telebirr_txn_id' => 'string',
        'receipt_number' => 'string',
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(MiscCharge::class, 'charge_id');
    }

    public function biller(): BelongsTo
    {
        return $this->belongsTo(Biller::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Find a payment by telebirr_txn_id across all tenant schemas.
     *
     * Webhooks arrive without a tenant context, so we search each provisioned
     * schema until we find a match. This is intentionally a cross-tenant
     * operation and should only be used for webhook/callback processing.
     */
    public static function findForWebhook(string $telebirrTxnId): ?self
    {
        $billers = \App\Models\Biller::where('active', true)->get();

        foreach ($billers as $biller) {
            $schema = \App\Support\Tenant::schemaForBiller($biller);

            $schemaExists = \Illuminate\Support\Facades\DB::selectOne(
                "SELECT 1 FROM information_schema.schemata WHERE schema_name = ?",
                [$schema]
            );

            if (! $schemaExists) {
                continue;
            }

            $payment = \App\Support\Tenant::runAs($biller, function () use ($telebirrTxnId) {
                return static::where('telebirr_txn_id', $telebirrTxnId)->first();
            });

            if ($payment) {
                return $payment;
            }
        }

        return null;
    }
}
