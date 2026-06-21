<?php

namespace App\Models;

use App\Enums\ChargeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MiscCharge extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'charge_code',
        'charge_type',
        'description',
        'amount',
        'status',
        'payment_id',
        'paid_at',
        'charged_by',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected $casts = [
        'amount'     => 'decimal:2',
        'paid_at'    => 'datetime',
        'voided_at'  => 'datetime',
        'charge_type' => ChargeType::class,
    ];

    public const STATUS_PENDING   = 'pending';
    public const STATUS_PAID      = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    // ── Relationships ─────────────────────────────────────────────────────

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function biller(): BelongsTo
    {
        return $this->belongsTo(Biller::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function chargedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'charged_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /**
     * Generate the next charge code for a given biller.
     * Format: CHG-YYYY-NNNNN (e.g. CHG-2026-00142)
     *
     * In schema-per-tenant mode, each schema has its own misc_charges table,
     * so no cross-tenant scope bypass is needed.
     */
    public static function generateCode(int $billerId): string
    {
        $year = now()->year;
        $last = static::query()
            ->whereYear('created_at', $year)
            ->count();

        return sprintf('CHG-%d-%05d', $year, $last + 1);
    }

    protected function description(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }

    protected function voidReason(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }
}
