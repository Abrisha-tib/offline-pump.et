<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillController extends Controller
{
    /**
     * List bills with pagination and filters
     */
    public function index(Request $request)
    {
        $query = Bill::with(['customer', 'payments'])
            ->whereHas('customer', function ($q) use ($request) {
                $q->where('biller_id', $request->user()->tenant_id);
            })
            ->where('status', '!=', 'voided');

        // Search by customer name or reference
        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $query->whereHas('customer', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('reference_code', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by billing month
        if ($request->filled('month')) {
            try {
                $month = \Carbon\Carbon::createFromFormat('Y-m', $request->month);
                $query->whereYear('billing_month', $month->year)
                    ->whereMonth('billing_month', $month->month);
            } catch (\Exception $e) {
                // Invalid month format, ignore
            }
        }

        // Filter by customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        $perPage = min((int) $request->input('per_page', 20), 100);
        $bills = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => $bills->map(function ($bill) {
                return [
                    'id' => $bill->id,
                    'customer_id' => $bill->customer_id,
                    'customer_name' => $bill->customer->name,
                    'customer_reference' => $bill->customer->reference_code,
                    'meter_no' => $bill->customer->meter_no,
                    'billing_month' => $bill->billing_month->format('Y-m'),
                    'amount' => $bill->amount,
                    'penalty_amount' => $bill->penalty_amount,
                    'total_amount' => $bill->total_amount,
                    'due_date' => $bill->due_date?->format('Y-m-d'),
                    'status' => $bill->status,
                    'paid_amount' => $bill->payments->sum('amount'),
                    'is_paid' => $bill->status === 'paid',
                    'created_at' => $bill->created_at->format('Y-m-d H:i:s'),
                ];
            }),
            'meta' => [
                'current_page' => $bills->currentPage(),
                'last_page' => $bills->lastPage(),
                'per_page' => $bills->perPage(),
                'total' => $bills->total(),
            ],
        ]);
    }

    /**
     * Get single bill details
     */
    public function show(Request $request, $id)
    {
        $bill = Bill::with(['customer', 'payments', 'meterReading'])
            ->whereHas('customer', function ($q) use ($request) {
                $q->where('biller_id', $request->user()->tenant_id);
            })
            ->findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $bill->id,
                'customer' => [
                    'id' => $bill->customer->id,
                    'name' => $bill->customer->name,
                    'reference_code' => $bill->customer->reference_code,
                    'meter_no' => $bill->customer->meter_no,
                    'meter_inch' => $bill->customer->meter_inch,
                    'address' => $bill->customer->address,
                    'phone' => $bill->customer->phone,
                ],
                'billing_month' => $bill->billing_month->format('Y-m'),
                'amount' => $bill->amount,
                'penalty_amount' => $bill->penalty_amount,
                'total_amount' => $bill->total_amount,
                'due_date' => $bill->due_date?->format('Y-m-d'),
                'status' => $bill->status,
                'meter_reading' => $bill->meterReading ? [
                    'id' => $bill->meterReading->id,
                    'current_reading' => $bill->meterReading->current_reading,
                    'previous_reading' => $bill->meterReading->previous_reading,
                    'consumption' => $bill->meterReading->consumption,
                    'reading_date' => $bill->meterReading->reading_date->format('Y-m-d'),
                ] : null,
                'payments' => $bill->payments->map(function ($payment) {
                    return [
                        'id' => $payment->id,
                        'amount' => $payment->amount,
                        'payment_date' => $payment->payment_date->format('Y-m-d'),
                        'payment_method' => $payment->payment_method,
                        'reference' => $payment->reference,
                    ];
                }),
                'paid_amount' => $bill->payments->sum('amount'),
                'balance_due' => max(0, $bill->total_amount - $bill->payments->sum('amount')),
                'is_paid' => $bill->status === 'paid',
                'is_overdue' => $bill->due_date && $bill->due_date->isPast() && $bill->status !== 'paid',
                'created_at' => $bill->created_at->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    /**
     * Sync bills - return bills updated since given timestamp
     */
    public function sync(Request $request)
    {
        $request->validate([
            'since' => 'nullable|date',
            'limit' => 'nullable|integer|max:1000',
        ]);

        $query = Bill::with(['customer', 'payments'])
            ->whereHas('customer', function ($q) use ($request) {
                $q->where('biller_id', $request->user()->tenant_id);
            });

        if ($request->filled('since')) {
            $query->where('updated_at', '>=', $request->since);
        }

        $limit = min((int) $request->input('limit', 100), 1000);
        $bills = $query->orderBy('updated_at')->limit($limit)->get();

        return response()->json([
            'data' => $bills->map(function ($bill) {
                return [
                    'id' => $bill->id,
                    'customer_id' => $bill->customer_id,
                    'customer_name' => $bill->customer->name,
                    'customer_reference' => $bill->customer->reference_code,
                    'meter_no' => $bill->customer->meter_no,
                    'billing_month' => $bill->billing_month->format('Y-m'),
                    'amount' => $bill->amount,
                    'penalty_amount' => $bill->penalty_amount,
                    'total_amount' => $bill->total_amount,
                    'due_date' => $bill->due_date?->format('Y-m-d'),
                    'status' => $bill->status,
                    'paid_amount' => $bill->payments->sum('amount'),
                    'updated_at' => $bill->updated_at->format('Y-m-d H:i:s'),
                    'deleted_at' => $bill->deleted_at?->format('Y-m-d H:i:s'),
                ];
            }),
            'meta' => [
                'synced_at' => now()->format('Y-m-d H:i:s'),
                'count' => $bills->count(),
                'has_more' => $bills->count() >= $limit,
            ],
        ]);
    }
}
