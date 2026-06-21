<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Biller;
use App\Models\Customer;
use App\Models\MeterReading;
use App\Enums\BillStatus;
use App\Exceptions\BillHoldException;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillingService
{
    /**
     * Generate a bill from a meter reading using tiered (slab) pricing.
     *
     * If the biller has a bill_hold_hours > 0 and the reading was recorded
     * within that window, billing is deferred — the reading stays PENDING
     * and the scheduled command (billing:process-pending) will pick it up
     * once the hold period expires.
     *
     * Pass $ignoreHold = true to bypass the hold (used by the scheduler and
     * by admin manual "Generate Bill" actions).
     */
    public function generateBillFromReading(
        MeterReading $reading,
        ?array $customRates = null,
        ?float $penaltyRate = null,
        bool $ignoreHold = false,
    ): Bill {
        // ── Hold-period check ─────────────────────────────────────────────────
        if (! $ignoreHold) {
            $biller    = Tenant::get();
            $holdHours = (int) ($biller?->setting?->bill_hold_hours ?? 48);

            if ($holdHours > 0 && $reading->created_at->diffInHours(now()) < $holdHours) {
                throw new BillHoldException(
                    "Reading #{$reading->id} is within the {$holdHours}-hour review window. " .
                    "Bill will be generated automatically after the hold period expires."
                );
            }
        }

        return DB::transaction(function () use ($reading, $customRates, $penaltyRate) {
            // Get biller settings for pricing
            $biller = Tenant::get();
            $customer = $reading->customer;

            // Use custom rates if provided, otherwise use biller defaults based on customer type
            $customerType = $customer?->customer_type ?? 'personnel';
            $slabs = $customRates ?? $this->getDefaultSlabs($biller, $customerType);

            // Calculate amount based on consumption tiers
            $consumption = (float) $reading->consumption;
            $consumptionAmount = $this->calculateTieredAmount($consumption, $slabs);

            // Get meter rent based on customer type and meter size (per inch)
            $customerType = $customer?->customer_type ?? 'personnel';
            $meterRentPerInch = match($customerType) {
                'company'    => (float) ($biller?->setting?->meter_rent_per_inch_company ?? 0),
                'government' => (float) ($biller?->setting?->meter_rent_per_inch_government ?? 0),
                'industry'   => (float) ($biller?->setting?->meter_rent_per_inch_industry ?? 0),
                default      => (float) ($biller?->setting?->meter_rent_per_inch_personnel ?? 0),
            };
            $meterInch = (float) ($customer?->meter_inch ?? 0);
            $meterRent = round($meterRentPerInch * $meterInch, 2);

            // Total amount before penalty
            $amount = $consumptionAmount + $meterRent;

            // Calculate penalty if applicable (applied to consumption amount only, not meter rent)
            $penalty = 0;
            if ($penaltyRate && $reading->customer?->hasOverdueBills()) {
                $penalty = $consumptionAmount * $penaltyRate;
            }

            // Check if bill already exists for this customer in this billing month
            $billingMonth = $reading->reading_date->format('Y-m-01');
            $existingBill = Bill::where('customer_id', $reading->customer_id)
                ->where('billing_month', $billingMonth)
                ->first();

            if ($existingBill) {
                // Link reading to existing bill
                $reading->update([
                    'bill_id' => $existingBill->id,
                    'status' => MeterReading::STATUS_BILLED,
                ]);

                Log::warning('bill_already_exists', [
                    'bill_id' => $existingBill->id,
                    'reading_id' => $reading->id,
                    'customer_id' => $reading->customer_id,
                    'billing_month' => $billingMonth,
                ]);

                return $existingBill;
            }

            // Create the bill
            $bill = Bill::create([
                'customer_id' => $reading->customer_id,
                'billing_month' => $billingMonth,
                'amount' => $amount,
                'penalty_amount' => $penalty,
                'total_amount' => $amount + $penalty,
                'status' => BillStatus::PENDING,
                'due_date' => now()->addDays((int) ($biller?->settings?->due_date_offset_days ?? 15)),
                'issued_by' => $reading->read_by, // Set to worker who recorded the reading
            ]);

            // Link reading to bill
            $reading->update([
                'bill_id' => $bill->id,
                'status' => MeterReading::STATUS_BILLED,
            ]);

            Log::info('bill_generated_from_reading', [
                'bill_id' => $bill->id,
                'reading_id' => $reading->id,
                'customer_id' => $reading->customer_id,
                'consumption' => $consumption,
                'amount' => $amount,
                'slabs_used' => count($slabs),
            ]);

            return $bill;
        });
    }

    /**
     * Calculate amount using tiered (slab) pricing
     * 
     * Example slabs:
     * [
     *   ['limit' => 5, 'rate' => 2.50],    // 0-5 m³ @ 2.50
     *   ['limit' => 15, 'rate' => 4.00],   // 5-15 m³ @ 4.00
     *   ['limit' => null, 'rate' => 6.50], // 15+ m³ @ 6.50
     * ]
     */
    public function calculateTieredAmount(float $consumption, array $slabs): float
    {
        if (empty($slabs)) {
            throw new \InvalidArgumentException('At least one pricing slab is required');
        }

        $amount = 0;
        $remaining = $consumption;
        $previousLimit = 0;

        foreach ($slabs as $slab) {
            $limit = $slab['limit'];
            $rate = $slab['rate'];

            if ($limit === null) {
                // Final tier: unlimited
                $amount += $remaining * $rate;
                break;
            }

            $tierSize = $limit - $previousLimit;
            
            if ($remaining <= 0) {
                break;
            }

            if ($remaining <= $tierSize) {
                $amount += $remaining * $rate;
                break;
            }

            $amount += $tierSize * $rate;
            $remaining -= $tierSize;
            $previousLimit = $limit;
        }

        return round($amount, 2);
    }

    /**
     * Get pricing slabs for a biller from settings based on customer type
     */
    public function getDefaultSlabs(Biller $biller, string $customerType = 'personnel'): array
    {
        $field = match($customerType) {
            'company'    => 'pricing_slabs_company',
            'government' => 'pricing_slabs_government',
            'industry'   => 'pricing_slabs_industry',
            default      => 'pricing_slabs_personnel',
        };
        $slabs = $biller->setting?->$field;

        if (empty($slabs)) {
            throw new \RuntimeException(
                'Pricing slabs not configured. Please configure water pricing tiers in Settings > Pricing.'
            );
        }

        return $slabs;
    }

    /**
     * Bulk generate bills from multiple readings
     */
    public function bulkGenerateBills(array $readingIds, ?array $customRates = null): array
    {
        $results = [
            'success' => [],
            'failed' => [],
        ];

        foreach ($readingIds as $readingId) {
            try {
                $reading = MeterReading::find($readingId);
                
                if (! $reading) {
                    $results['failed'][] = ['id' => $readingId, 'reason' => 'Reading not found'];
                    continue;
                }

                if ($reading->status !== MeterReading::STATUS_PENDING) {
                    $results['failed'][] = [
                        'id' => $readingId, 
                        'reason' => 'Reading status is ' . $reading->status
                    ];
                    continue;
                }

                $bill = $this->generateBillFromReading($reading, $customRates);
                $results['success'][] = [
                    'reading_id' => $readingId,
                    'bill_id' => $bill->id,
                    'amount' => $bill->total_amount,
                ];

            } catch (\Throwable $e) {
                Log::error('bulk_bill_generation_failed', [
                    'reading_id' => $readingId,
                    'error' => $e->getMessage(),
                ]);

                $results['failed'][] = [
                    'id' => $readingId,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Process CSV upload of meter readings
     */
    public function processCsvRow(array $row, int $billerId, int $readBy): ?MeterReading
    {
        // Trim all string values
        $row = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row);

        $name = $row['name'] ?? '';
        $currentReading = $row['current_reading'] ?? null;

        // Validate required fields
        if (! empty($name) && (empty($currentReading) && $currentReading !== '0' && $currentReading !== 0)) {
            throw new \InvalidArgumentException('Missing current_reading');
        }

        if (empty($name)) {
            throw new \InvalidArgumentException('Missing name — provide customer name to identify the customer');
        }

        // Find customer by name
        $customer = Customer::query()
            ->where('name', 'like', '%' . $name . '%')
            ->first();

        if (! $customer) {
            throw new \RuntimeException('Customer not found: ' . $name);
        }

        $readingDate = isset($row['reading_date']) 
            ? \Carbon\Carbon::parse($row['reading_date'])
            : now();

        // Check for duplicate reading in the same billing month
        $existing = MeterReading::query()
            ->where('customer_id', $customer->id)
            ->whereYear('reading_date', $readingDate->year)
            ->whereMonth('reading_date', $readingDate->month)
            ->first();

        if ($existing) {
            throw new \RuntimeException(
                'Reading already exists for this customer in ' . $readingDate->format('F Y')
            );
        }

        // Create the reading (consumption calculated automatically)
        $reading = MeterReading::create([
            'customer_id' => $customer->id,
            'current_reading' => (float) $row['current_reading'],
            'reading_date' => $readingDate,
            'status' => MeterReading::STATUS_PENDING,
            'read_by' => $readBy,
            'notes' => $row['notes'] ?? null,
        ]);

        // Auto-generate bill
        try {
            $this->generateBillFromReading($reading);
        } catch (\Throwable $e) {
            Log::error('csv_auto_bill_generation_failed', [
                'reading_id' => $reading->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $reading;
    }
}
