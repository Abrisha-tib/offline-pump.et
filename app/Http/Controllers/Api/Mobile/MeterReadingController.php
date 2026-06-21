<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\MeterReading;
use App\Services\AuditService;
use App\Services\BehavioralAnomalyService;
use App\Services\BillingService;
use App\Services\MeterReadingQuotaService;
use App\Exceptions\BillHoldException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MeterReadingController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
        private readonly AuditService $auditService,
        private readonly MeterReadingQuotaService $readingQuotaService,
        private readonly BehavioralAnomalyService $anomalyService,
    ) {}

    /**
     * List meter readings with pagination and filters
     */
    public function index(Request $request)
    {
        $query = MeterReading::with(['customer', 'reader'])
            ->whereHas('customer', function ($q) use ($request) {
                $q->where('biller_id', $request->user()->tenant_id);
            });

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->filled('from_date')) {
            $query->whereDate('reading_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('reading_date', '<=', $request->to_date);
        }

        // Filter by customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        $perPage = min((int) $request->input('per_page', 20), 100);
        $readings = $query->orderByDesc('reading_date')->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'data' => $readings->map(function ($reading) {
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
                    'read_by' => $reading->reader->name,
                    'notes' => $reading->notes,
                    'meter_changed' => $reading->meter_changed,
                    'created_at' => $reading->created_at->format('Y-m-d H:i:s'),
                ];
            }),
            'meta' => [
                'current_page' => $readings->currentPage(),
                'last_page' => $readings->lastPage(),
                'per_page' => $readings->perPage(),
                'total' => $readings->total(),
            ],
        ]);
    }

    /**
     * Get single meter reading details
     */
    public function show(Request $request, $id)
    {
        $reading = MeterReading::with(['customer', 'reader', 'bill'])
            ->whereHas('customer', function ($q) use ($request) {
                $q->where('biller_id', $request->user()->tenant_id);
            })
            ->findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $reading->id,
                'customer_id' => $reading->customer_id,
                'customer' => [
                    'id' => $reading->customer->id,
                    'name' => $reading->customer->name,
                    'reference_code' => $reading->customer->reference_code,
                    'meter_no' => $reading->customer->meter_no,
                    'meter_inch' => $reading->customer->meter_inch,
                    'address' => $reading->customer->address,
                ],
                'previous_reading' => $reading->previous_reading,
                'current_reading' => $reading->current_reading,
                'consumption' => $reading->consumption,
                'reading_date' => $reading->reading_date->format('Y-m-d'),
                'status' => $reading->status,
                'read_by' => $reading->reader->name,
                'notes' => $reading->notes,
                'meter_changed' => $reading->meter_changed,
                'meter_change_reason' => $reading->meter_change_reason,
                'bill' => $reading->bill ? [
                    'id' => $reading->bill->id,
                    'amount' => $reading->bill->amount,
                    'status' => $reading->bill->status,
                ] : null,
                'created_at' => $reading->created_at->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    /**
     * Create a new meter reading
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'current_reading' => 'required|numeric|min:0',
            'reading_date' => 'required|date',
            'previous_reading' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'meter_image' => 'nullable|string', // Base64 encoded image
        ]);

        $customer = Customer::findOrFail($request->customer_id);

        // Authorization check
        if ($customer->biller_id !== $request->user()->tenant_id) {
            return response()->json([
                'message' => 'Unauthorized access to customer data',
            ], 403);
        }

        // Check quota
        $quotaCheck = $this->readingQuotaService->checkQuota($request->user()->id, $request->user()->tenant_id, 1);
        if (!$quotaCheck['allowed']) {
            return response()->json([
                'message' => 'Daily quota exceeded',
                'quota_remaining' => $quotaCheck['remaining'],
            ], 429);
        }

        // Check for anomaly
        $anomalyCheck = $this->anomalyService->checkAnomaly($request->ip(), $request->user()->id, 'meter_reading.created');
        if ($anomalyCheck['flagged']) {
            return response()->json([
                'message' => 'Suspicious activity detected',
                'reason' => $anomalyCheck['reason'],
            ], 403);
        }

        // Check if this is first reading or meter changed
        $hasHistory = MeterReading::where('customer_id', $customer->id)->exists();
        $meterChanged = $customer->meter_changed;

        // Validate previous reading if needed
        if (!$hasHistory || $meterChanged) {
            if (!$request->filled('previous_reading')) {
                return response()->json([
                    'message' => 'Previous reading is required for first reading or meter change',
                ], 422);
            }
        }

        // Validate current reading not less than previous
        $previousReading = $request->previous_reading ?? null;
        if ($previousReading === null && $hasHistory) {
            $lastReading = MeterReading::where('customer_id', $customer->id)
                ->where('status', '!=', MeterReading::STATUS_FLAGGED)
                ->orderBy('reading_date', 'desc')
                ->orderBy('id', 'desc')
                ->first();
            $previousReading = $lastReading?->current_reading;
        }

        if ($previousReading !== null && $request->current_reading < $previousReading) {
            return response()->json([
                'message' => 'Current reading cannot be less than previous reading',
                'previous_reading' => $previousReading,
            ], 422);
        }

        // Check for duplicate in same billing month
        $readingDate = \Carbon\Carbon::parse($request->reading_date);
        $existing = MeterReading::where('customer_id', $request->customer_id)
            ->whereYear('reading_date', $readingDate->year)
            ->whereMonth('reading_date', $readingDate->month)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Reading already exists for this billing month',
                'existing_reading_id' => $existing->id,
            ], 422);
        }

        // Create reading
        try {
            $reading = DB::transaction(function () use ($request, $customer, $meterChanged, $previousReading) {
                // Anomaly detection
                $anomalyThreshold = (float) config('meter_readings.anomaly_threshold_percent', 20);
                $readingStatus = MeterReading::STATUS_PENDING;
                $anomalyReason = null;

                if ($previousReading !== null && $previousReading > 0) {
                    $consumption = $request->current_reading - $previousReading;
                    $variancePercent = ($consumption / $previousReading) * 100;

                    if (abs($variancePercent) > $anomalyThreshold) {
                        $readingStatus = MeterReading::STATUS_FLAGGED;
                        $anomalyReason = $variancePercent > 0
                            ? "Reading variance: +" . number_format($variancePercent, 2) . "% exceeds threshold"
                            : "Reading variance: " . number_format($variancePercent, 2) . "% (negative) exceeds threshold";
                    }
                }

                $reading = MeterReading::create([
                    'customer_id' => $request->customer_id,
                    'previous_reading' => $previousReading,
                    'current_reading' => $request->current_reading,
                    'reading_date' => $request->reading_date,
                    'status' => $readingStatus,
                    'read_by' => $request->user()->id,
                    'notes' => $anomalyReason ? ($request->notes ?? '') . " | {$anomalyReason}" : $request->notes,
                    'meter_changed' => $meterChanged,
                    'meter_change_reason' => $meterChanged ? $customer->meter_change_reason : null,
                ]);

                // Clear meter changed flag
                if ($meterChanged) {
                    $customer->update([
                        'meter_changed' => false,
                        'meter_change_previous_reading' => null,
                        'meter_change_reason' => null,
                    ]);
                }

                return $reading;
            });

            // Auto-generate bill
            try {
                $bill = $this->billingService->generateBillFromReading($reading);
                $message = $reading->status === MeterReading::STATUS_FLAGGED
                    ? 'Reading flagged for review'
                    : 'Reading saved and bill generated';
            } catch (BillHoldException) {
                $message = 'Reading saved (bill on hold)';
            } catch (\Throwable $e) {
                Log::error('auto_bill_generation_failed', [
                    'reading_id' => $reading->id,
                    'error' => $e->getMessage(),
                ]);
                $message = 'Reading saved (bill generation failed)';
            }

            // Audit log
            $this->auditService->record([
                'user_id' => $request->user()->id,
                'action' => 'meter_reading.created',
                'auditable_type' => MeterReading::class,
                'auditable_id' => $reading->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'customer_id' => $request->customer_id,
                    'consumption' => $reading->consumption,
                    'status' => $reading->status,
                ],
            ]);

            return response()->json([
                'message' => $message,
                'data' => [
                    'id' => $reading->id,
                    'customer_id' => $reading->customer_id,
                    'current_reading' => $reading->current_reading,
                    'previous_reading' => $reading->previous_reading,
                    'consumption' => $reading->consumption,
                    'reading_date' => $reading->reading_date->format('Y-m-d'),
                    'status' => $reading->status,
                ],
            ], 201);

        } catch (\Throwable $e) {
            Log::error('meter_reading_creation_failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Failed to create meter reading',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update meter reading
     */
    public function update(Request $request, $id)
    {
        $reading = MeterReading::with('customer')->findOrFail($id);

        // Authorization check
        if ($reading->customer->biller_id !== $request->user()->tenant_id) {
            return response()->json([
                'message' => 'Unauthorized access to reading data',
            ], 403);
        }

        $request->validate([
            'current_reading' => 'required|numeric|min:0',
            'reading_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        // Validate current reading not less than previous
        if ($request->current_reading < $reading->previous_reading) {
            return response()->json([
                'message' => 'Current reading cannot be less than previous reading',
                'previous_reading' => $reading->previous_reading,
            ], 422);
        }

        try {
            DB::transaction(function () use ($reading, $request) {
                $reading->update([
                    'current_reading' => $request->current_reading,
                    'reading_date' => $request->reading_date,
                    'notes' => $request->notes,
                ]);
            });

            // Audit log
            $this->auditService->record([
                'user_id' => $request->user()->id,
                'action' => 'meter_reading.updated',
                'auditable_type' => MeterReading::class,
                'auditable_id' => $reading->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'message' => 'Reading updated successfully',
                'data' => [
                    'id' => $reading->id,
                    'current_reading' => $reading->current_reading,
                    'reading_date' => $reading->reading_date->format('Y-m-d'),
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to update reading',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sync meter readings - return readings updated since given timestamp
     */
    public function sync(Request $request)
    {
        $request->validate([
            'since' => 'nullable|date',
            'limit' => 'nullable|integer|max:1000',
        ]);

        $query = MeterReading::with(['customer', 'reader'])
            ->whereHas('customer', function ($q) use ($request) {
                $q->where('biller_id', $request->user()->tenant_id);
            });

        if ($request->filled('since')) {
            $query->where('updated_at', '>=', $request->since);
        }

        $limit = min((int) $request->input('limit', 100), 1000);
        $readings = $query->orderBy('updated_at')->limit($limit)->get();

        return response()->json([
            'data' => $readings->map(function ($reading) {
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
                    'read_by' => $reading->reader->name,
                    'notes' => $reading->notes,
                    'meter_changed' => $reading->meter_changed,
                    'updated_at' => $reading->updated_at->format('Y-m-d H:i:s'),
                    'deleted_at' => $reading->deleted_at?->format('Y-m-d H:i:s'),
                ];
            }),
            'meta' => [
                'synced_at' => now()->format('Y-m-d H:i:s'),
                'count' => $readings->count(),
                'has_more' => $readings->count() >= $limit,
            ],
        ]);
    }
}
