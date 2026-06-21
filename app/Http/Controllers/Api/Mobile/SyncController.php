<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\MeterReading;
use App\Models\Bill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncController extends Controller
{
    /**
     * Upload offline data from mobile app
     * Accepts batch of meter readings created offline
     */
    public function upload(Request $request)
    {
        $request->validate([
            'meter_readings' => 'required|array',
            'meter_readings.*.customer_id' => 'required|exists:customers,id',
            'meter_readings.*.current_reading' => 'required|numeric|min:0',
            'meter_readings.*.reading_date' => 'required|date',
            'meter_readings.*.previous_reading' => 'nullable|numeric|min:0',
            'meter_readings.*.notes' => 'nullable|string',
            'meter_readings.*.created_at' => 'nullable|date',
            'device_timestamp' => 'required|date',
        ]);

        $results = [
            'successful' => 0,
            'failed' => 0,
            'conflicts' => 0,
            'errors' => [],
        ];

        $deviceTimestamp = $request->device_timestamp;

        foreach ($request->meter_readings as $index => $readingData) {
            try {
                $customer = Customer::findOrFail($readingData['customer_id']);

                // Authorization check
                if ($customer->biller_id !== $request->user()->tenant_id) {
                    $results['failed']++;
                    $results['errors'][] = "Reading {$index}: Unauthorized customer access";
                    continue;
                }

                // Check for conflicts - if reading already exists for this customer/month
                $readingDate = \Carbon\Carbon::parse($readingData['reading_date']);
                $existing = MeterReading::where('customer_id', $readingData['customer_id'])
                    ->whereYear('reading_date', $readingDate->year)
                    ->whereMonth('reading_date', $readingDate->month)
                    ->first();

                if ($existing) {
                    $results['conflicts']++;
                    $results['errors'][] = "Reading {$index}: Conflict - reading already exists for this billing month";
                    continue;
                }

                // Check for first reading or meter changed
                $hasHistory = MeterReading::where('customer_id', $customer->id)->exists();
                $meterChanged = $customer->meter_changed;

                if (!$hasHistory || $meterChanged) {
                    if (!isset($readingData['previous_reading'])) {
                        $results['failed']++;
                        $results['errors'][] = "Reading {$index}: Previous reading required";
                        continue;
                    }
                }

                // Get previous reading if not provided
                $previousReading = $readingData['previous_reading'] ?? null;
                if ($previousReading === null && $hasHistory) {
                    $lastReading = MeterReading::where('customer_id', $customer->id)
                        ->where('status', '!=', MeterReading::STATUS_FLAGGED)
                        ->orderBy('reading_date', 'desc')
                        ->orderBy('id', 'desc')
                        ->first();
                    $previousReading = $lastReading?->current_reading;
                }

                // Validate current reading not less than previous
                if ($previousReading !== null && $readingData['current_reading'] < $previousReading) {
                    $results['failed']++;
                    $results['errors'][] = "Reading {$index}: Current reading less than previous";
                    continue;
                }

                // Create reading
                DB::transaction(function () use ($readingData, $customer, $meterChanged, $previousReading, $request) {
                    // Basic anomaly detection
                    $anomalyThreshold = (float) config('meter_readings.anomaly_threshold_percent', 20);
                    $readingStatus = MeterReading::STATUS_PENDING;
                    $anomalyReason = null;

                    if ($previousReading !== null && $previousReading > 0) {
                        $consumption = $readingData['current_reading'] - $previousReading;
                        $variancePercent = ($consumption / $previousReading) * 100;

                        if (abs($variancePercent) > $anomalyThreshold) {
                            $readingStatus = MeterReading::STATUS_FLAGGED;
                            $anomalyReason = "Reading variance: " . number_format($variancePercent, 2) . "% exceeds threshold";
                        }
                    }

                    MeterReading::create([
                        'customer_id' => $readingData['customer_id'],
                        'previous_reading' => $previousReading,
                        'current_reading' => $readingData['current_reading'],
                        'reading_date' => $readingData['reading_date'],
                        'status' => $readingStatus,
                        'read_by' => $request->user()->id,
                        'notes' => $anomalyReason ? ($readingData['notes'] ?? '') . " | {$anomalyReason}" : $readingData['notes'],
                        'meter_changed' => $meterChanged,
                        'meter_change_reason' => $meterChanged ? $customer->meter_change_reason : null,
                        'created_at' => $readingData['created_at'] ?? now(),
                    ]);

                    // Clear meter changed flag
                    if ($meterChanged) {
                        $customer->update([
                            'meter_changed' => false,
                            'meter_change_previous_reading' => null,
                            'meter_change_reason' => null,
                        ]);
                    }
                });

                $results['successful']++;

            } catch (\Throwable $e) {
                $results['failed']++;
                $results['errors'][] = "Reading {$index}: " . $e->getMessage();
                Log::error('sync_upload_failed', [
                    'index' => $index,
                    'error' => $e->getMessage(),
                    'data' => $readingData,
                ]);
            }
        }

        return response()->json([
            'message' => 'Sync upload completed',
            'data' => $results,
            'server_timestamp' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Download data for offline use
     * Returns all data needed for offline operation
     */
    public function download(Request $request)
    {
        $request->validate([
            'since' => 'nullable|date',
            'include_customers' => 'nullable|boolean',
            'include_readings' => 'nullable|boolean',
            'include_bills' => 'nullable|boolean',
        ]);

        $since = $request->since;
        $tenantId = $request->user()->tenant_id;

        $data = [];

        // Customers
        if ($request->input('include_customers', true)) {
            $customerQuery = Customer::where('biller_id', $tenantId)->where('status', 'active');
            if ($since) {
                $customerQuery->where('updated_at', '>=', $since);
            }
            $data['customers'] = $customerQuery->orderBy('name')->get()->map(function ($customer) {
                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'reference_code' => $customer->reference_code,
                    'phone' => $customer->phone,
                    'meter_no' => $customer->meter_no,
                    'meter_inch' => $customer->meter_inch,
                    'address' => $customer->address,
                    'kebele' => $customer->kebele,
                    'customer_type' => $customer->customer_type,
                    'status' => $customer->status,
                    'meter_changed' => $customer->meter_changed,
                    'updated_at' => $customer->updated_at->format('Y-m-d H:i:s'),
                ];
            });
        }

        // Meter Readings
        if ($request->input('include_readings', true)) {
            $readingQuery = MeterReading::with(['customer'])
                ->whereHas('customer', function ($q) use ($tenantId) {
                    $q->where('biller_id', $tenantId);
                });
            if ($since) {
                $readingQuery->where('updated_at', '>=', $since);
            }
            $data['meter_readings'] = $readingQuery->orderBy('reading_date', 'desc')->limit(500)->get()->map(function ($reading) {
                return [
                    'id' => $reading->id,
                    'customer_id' => $reading->customer_id,
                    'customer_name' => $reading->customer->name,
                    'customer_reference' => $reading->customer->reference_code,
                    'meter_no' => $reading->customer->meter_no,
                    'previous_reading' => $reading->previous_reading,
                    'current_reading' => $reading->current_reading,
                    'consumption' => $reading->consumption,
                    'reading_date' => $reading->reading_date->format('Y-m-d'),
                    'status' => $reading->status,
                    'notes' => $reading->notes,
                    'updated_at' => $reading->updated_at->format('Y-m-d H:i:s'),
                ];
            });
        }

        // Bills
        if ($request->input('include_bills', true)) {
            $billQuery = Bill::with(['customer'])
                ->whereHas('customer', function ($q) use ($tenantId) {
                    $q->where('biller_id', $tenantId);
                })
                ->where('status', '!=', 'voided');
            if ($since) {
                $billQuery->where('updated_at', '>=', $since);
            }
            $data['bills'] = $billQuery->latest()->limit(500)->get()->map(function ($bill) {
                return [
                    'id' => $bill->id,
                    'customer_id' => $bill->customer_id,
                    'customer_name' => $bill->customer->name,
                    'customer_reference' => $bill->customer->reference_code,
                    'billing_month' => $bill->billing_month->format('Y-m'),
                    'amount' => $bill->amount,
                    'penalty_amount' => $bill->penalty_amount,
                    'total_amount' => $bill->total_amount,
                    'due_date' => $bill->due_date?->format('Y-m-d'),
                    'status' => $bill->status,
                    'updated_at' => $bill->updated_at->format('Y-m-d H:i:s'),
                ];
            });
        }

        return response()->json([
            'message' => 'Data download completed',
            'data' => $data,
            'server_timestamp' => now()->format('Y-m-d H:i:s'),
            'meta' => [
                'customers_count' => $data['customers']?->count() ?? 0,
                'readings_count' => $data['meter_readings']?->count() ?? 0,
                'bills_count' => $data['bills']?->count() ?? 0,
            ],
        ]);
    }

    /**
     * Get sync status
     * Returns information about last sync and pending changes
     */
    public function status(Request $request)
    {
        $tenantId = $request->user()->tenant_id;
        $lastSync = $request->input('last_sync');

        $pendingChanges = [
            'customers' => 0,
            'meter_readings' => 0,
            'bills' => 0,
        ];

        if ($lastSync) {
            $lastSyncDate = \Carbon\Carbon::parse($lastSync);

            $pendingChanges['customers'] = Customer::where('biller_id', $tenantId)
                ->where('updated_at', '>', $lastSyncDate)
                ->count();

            $pendingChanges['meter_readings'] = MeterReading::whereHas('customer', function ($q) use ($tenantId) {
                $q->where('biller_id', $tenantId);
            })
            ->where('updated_at', '>', $lastSyncDate)
            ->count();

            $pendingChanges['bills'] = Bill::whereHas('customer', function ($q) use ($tenantId) {
                $q->where('biller_id', $tenantId);
            })
            ->where('updated_at', '>', $lastSyncDate)
            ->count();
        }

        return response()->json([
            'data' => [
                'server_timestamp' => now()->format('Y-m-d H:i:s'),
                'last_sync' => $lastSync,
                'pending_changes' => $pendingChanges,
                'has_pending_changes' => array_sum($pendingChanges) > 0,
            ],
        ]);
    }
}
