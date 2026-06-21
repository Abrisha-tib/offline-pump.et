<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class MeterReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'previous_reading',
        'current_reading',
        'consumption',
        'reading_date',
        'status',
        'meter_image_path',
        'read_by',
        'notes',
        'bill_id',
        'meter_changed',
        'meter_change_reason',
        'reason_codes',
    ];

    protected $casts = [
        'previous_reading' => 'decimal:2',
        'current_reading' => 'decimal:2',
        'consumption' => 'decimal:2',
        'reading_date' => 'date',
        'meter_changed' => 'boolean',
        'reason_codes' => 'array',
    ];

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_BILLED = 'billed';
    public const STATUS_ESTIMATED = 'estimated';
    public const STATUS_FLAGGED = 'flagged';

    // Anomaly thresholds
    public const ANOMALY_MULTIPLIER   = 3.0;  // 3× average = spike (was 5×, too lenient)
    public const ANOMALY_DROP_RATIO   = 0.15; // consumption < 15% of average = suspicious drop
    public const ANOMALY_STD_DEV      = 3.0;  // standard deviations for outlier detection
    public const MINIMUM_DATA_POINTS  = 3;    // need 3+ readings for statistical analysis

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'read_by');
    }

    /**
     * Auto-calculate consumption when saving
     */
    protected static function booted(): void
    {
        static::saving(function ($reading) {
            // Calculate consumption if not explicitly set
            if ($reading->current_reading !== null) {
                $previous = $reading->previous_reading ?? $reading->getPreviousReadingFromHistory();
                
                if ($previous !== null) {
                    $reading->consumption = max(0, $reading->current_reading - $previous);
                    $reading->previous_reading = $previous;
                } else {
                    // First reading - consumption is the full reading (or 0 if you prefer)
                    $reading->consumption = $reading->current_reading;
                }
            }

            // Anomaly detection
            if ($reading->isDirty('consumption')) {
                $reading->detectAnomaly();
            }
        });

        static::saved(function ($reading) {
            // Process workflows if reason_codes were provided and changed
            if ($reading->isDirty('reason_codes') && !empty($reading->reason_codes)) {
                $reading->processWorkflows();
            }
        });
    }

    /**
     * Get the previous reading from this customer's history
     */
    public function getPreviousReadingFromHistory(): ?float
    {
        $lastReading = static::query()
            ->where('customer_id', $this->customer_id)
            ->where('id', '!=', $this->id ?? 0)
            ->where('status', '!=', self::STATUS_FLAGGED)
            ->orderBy('reading_date', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        return $lastReading?->current_reading;
    }

    /**
     * Detect anomalous consumption patterns and flag the reading if found.
     *
     * Checks performed (all require MINIMUM_DATA_POINTS of history):
     *
     *  1. Spike          — consumption > average × ANOMALY_MULTIPLIER (3×)
     *  2. Statistical    — consumption is > 3 standard deviations from mean
     *  3. Zero usage     — consumption = 0 but customer normally uses water
     *  4. Sudden drop    — consumption < 15% of average (possible bypass/leak before meter)
     *  5. Negative delta — current reading < previous (meter rollback / data entry error)
     *  6. Consecutive zeros — last 2 readings were also zero (meter likely broken/bypassed)
     *  7. First reading spike — no history yet but reading is implausibly high (> 500 m³)
     */
    public function detectAnomaly(): void
    {
        // ── Check 7: first-reading sanity (no history needed) ────────────────
        $history = static::query()
            ->where('customer_id', $this->customer_id)
            ->where('id', '!=', $this->id ?? 0)
            ->where('status', '!=', self::STATUS_FLAGGED)
            ->where('consumption', '>', 0)
            ->orderBy('reading_date', 'desc')
            ->take(12)
            ->pluck('consumption');

        if ($history->isEmpty()) {
            // No prior readings — flag implausibly high OR zero first readings.
            if ($this->consumption == 0) {
                $this->_flagAnomaly(__('meter_readings.anomaly.zero_consumption', [
                    'average' => number_format(0, 2),
                ]));
            } elseif ($this->consumption > 500) {
                $this->_flagAnomaly(__('meter_readings.anomaly.first_reading_spike', [
                    'consumption' => number_format($this->consumption, 2),
                ]));
            }
            return;
        }

        // Any customer with at least 1 prior reading — always flag zero consumption
        if ($this->consumption == 0) {
            $this->_flagAnomaly(__('meter_readings.anomaly.zero_consumption', [
                'average' => number_format((float) $history->avg(), 2),
            ]));
            return; // Zero is enough reason to flag; skip further checks
        }

        if ($history->count() < self::MINIMUM_DATA_POINTS) {
            return; // Not enough data for statistical analysis yet.
        }

        $average = (float) $history->avg();
        $stdDev  = $this->calculateStdDev($history);
        $reasons = [];

        // ── Check 1: Spike ────────────────────────────────────────────────────
        if ($average > 0 && $this->consumption > ($average * self::ANOMALY_MULTIPLIER)) {
            $reasons[] = __('meter_readings.anomaly.spike', [
                'consumption' => number_format($this->consumption, 2),
                'multiplier' => number_format($this->consumption / $average, 1),
                'average' => number_format($average, 2),
            ]);
        }

        // ── Check 2: Statistical outlier ──────────────────────────────────────
        if ($stdDev > 0 && abs($this->consumption - $average) > ($stdDev * self::ANOMALY_STD_DEV)) {
            $reasons[] = __('meter_readings.anomaly.statistical_outlier', [
                'deviations' => number_format(abs($this->consumption - $average) / $stdDev, 1),
                'average' => number_format($average, 2),
                'std_dev' => number_format($stdDev, 2),
            ]);
        }

        // ── Check 3: Zero consumption (already handled above for < 3 data points) ─

        // ── Check 4: Sudden drop (possible meter bypass or leak before meter) ─
        if ($average > 0 && $this->consumption > 0
            && ($this->consumption / $average) < self::ANOMALY_DROP_RATIO) {
            $reasons[] = __('meter_readings.anomaly.sudden_drop', [
                'consumption' => number_format($this->consumption, 2),
                'percent' => number_format(($this->consumption / $average) * 100, 0),
                'average' => number_format($average, 2),
            ]);
        }

        // ── Check 7: Baseline breakout (stable customer suddenly spikes) ───────
        $maxHistorical = (float) $history->max();
        if ($maxHistorical > 0 && $maxHistorical < 200 && $this->consumption > ($maxHistorical * 2)) {
            $reasons[] = __('meter_readings.anomaly.baseline_spike', [
                'max' => number_format($maxHistorical, 2),
                'consumption' => number_format($this->consumption, 2),
            ]);
        }

        // ── Check 8: Below historical minimum (drop lower than ever before) ────
        $minHistorical = (float) $history->min();
        if ($minHistorical > 0 && $this->consumption > 0 && $this->consumption < $minHistorical) {
            $reasons[] = __('meter_readings.anomaly.below_minimum', [
                'min' => number_format($minHistorical, 2),
                'consumption' => number_format($this->consumption, 2),
            ]);
        }

        // ── Check 5: Negative delta (current < previous) ──────────────────────
        // The model already prevents negative consumption via max(0,...) but the
        // raw values may still indicate a rollback — flag if previous > current.
        if ($this->previous_reading !== null
            && $this->current_reading < $this->previous_reading) {
            $reasons[] = __('meter_readings.anomaly.rollback', [
                'current' => number_format($this->current_reading, 2),
                'previous' => number_format($this->previous_reading, 2),
            ]);
        }

        // ── Check 6: Consecutive zeros ────────────────────────────────────────
        if ($this->consumption == 0) {
            $recentZeros = static::query()
                ->where('customer_id', $this->customer_id)
                ->where('id', '!=', $this->id ?? 0)
                ->where('consumption', 0)
                ->orderBy('reading_date', 'desc')
                ->take(2)
                ->count();

            if ($recentZeros >= 2) {
                $reasons[] = __('meter_readings.anomaly.consecutive_zeros');
            }
        }

        if (! empty($reasons)) {
            $this->_flagAnomaly(implode(' ', $reasons));
        }
    }

    /**
     * Apply the anomaly flag to this reading (DRY helper).
     */
    private function _flagAnomaly(string $reason): void
    {
        if ($this->status === self::STATUS_PENDING) {
            $this->status = self::STATUS_FLAGGED;
        }
        $this->notes = trim(($this->notes ?? '') . "\n[" . __('meter_readings.anomaly.prefix') . "] " . $reason);
    }

    /**
     * Calculate standard deviation
     */
    private function calculateStdDev($values): float
    {
        $count = $values->count();
        if ($count < 2) {
            return 0;
        }

        $mean = $values->avg();
        $variance = $values->map(fn ($v) => pow($v - $mean, 2))->avg();

        return sqrt($variance);
    }

    /**
     * Scope: Pending readings ready for billing
     */
    public function scopePendingForBilling($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope: Flagged readings needing review
     */
    public function scopeFlagged($query)
    {
        return $query->where('status', self::STATUS_FLAGGED);
    }

    /**
     * Approve a flagged reading
     */
    public function approve(string $approverNotes = null): void
    {
        if ($this->status !== self::STATUS_FLAGGED) {
            throw new \RuntimeException('Only flagged readings can be approved');
        }

        $this->update([
            'status' => self::STATUS_PENDING,
            'notes' => trim(($this->notes ?? '') . "\n[APPROVED] " . ($approverNotes ?? 'Manually approved')),
        ]);
    }

    /**
     * Process automated workflows based on reason codes (Exception Processing)
     */
    public function processWorkflows(): void
    {
        if (empty($this->reason_codes)) {
            return;
        }

        $codes = $this->reason_codes;
        $workflowNotes = [];
        $needsFlagging = false;

        // 1. Accessibility issues -> Field Re-visit Task
        if (array_intersect(['meter_locked', 'meter_buried', 'inaccessible'], $codes)) {
            // TODO: Generate Field Re-visit Task in Work Management Module
            $workflowNotes[] = '[SYSTEM] Generated Field Re-visit Task.';
        }

        // 2. Technical issues -> Maintenance Work Order
        if (array_intersect(['meter_not_working', 'meter_backwards', 'meter_stolen'], $codes)) {
            // TODO: Create Maintenance Work Order
            $workflowNotes[] = '[SYSTEM] Generated Maintenance Work Order.';
        }

        // 3. Flagging & Estimations
        if (array_intersect(['meter_glass_broken', 'digits_illegible'], $codes)) {
            $workflowNotes[] = '[SYSTEM] Tagged for estimated billing review.';
            $needsFlagging = true;
        }

        if (array_intersect(['leakage_after_meter', 'illegal_connection'], $codes)) {
            $workflowNotes[] = '[SYSTEM] Flagged for manual review due to leakage/illegal connection alert.';
            $needsFlagging = true;
        }

        if (in_array('house_vacant', $codes)) {
            $workflowNotes[] = '[SYSTEM] Customer account flagged as vacant.';
            // TODO: Call Customer/Account service to update status
        }

        if (!empty($workflowNotes) || $needsFlagging) {
            $updates = [];

            if ($needsFlagging && $this->status === self::STATUS_PENDING) {
                $updates['status'] = self::STATUS_FLAGGED;
            }

            if (!empty($workflowNotes)) {
                $updates['notes'] = trim(($this->notes ?? '') . "\n" . implode("\n", $workflowNotes));
            }

            // Use update quietly to prevent recursion on saved event
            $this->updateQuietly($updates);
        }
    }

    /**
     * Calculate meter rent based on biller settings and customer meter inch
     */
    public function meterRent(): float
    {
        if (!$this->customer) {
            return 0;
        }

        $biller = \App\Support\Tenant::get();
        $billerSetting = \App\Models\BillerSetting::where('tenant_id', $biller->id)->first();

        $customerType = $this->customer->customer_type ?? 'personnel';
        $meterRentPerInch = match($customerType) {
            'company'    => (float) ($billerSetting->meter_rent_per_inch_company ?? 0),
            'government' => (float) ($billerSetting->meter_rent_per_inch_government ?? 0),
            'industry'   => (float) ($billerSetting->meter_rent_per_inch_industry ?? 0),
            default      => (float) ($billerSetting->meter_rent_per_inch_personnel ?? 0),
        };

        $meterInch = (float) ($this->customer->meter_inch ?? 0);
        return round($meterRentPerInch * $meterInch, 2);
    }

    protected function notes(): Attribute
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

    protected function meterChangeReason(): Attribute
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
