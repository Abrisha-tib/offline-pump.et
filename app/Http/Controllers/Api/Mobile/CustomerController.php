<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /**
     * List customers with pagination and filters
     */
    public function index(Request $request)
    {
        $query = Customer::query()
            ->where('biller_id', $request->user()->tenant_id)
            ->where('status', 'active');

        // Search by name, phone, or reference code
        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('reference_code', 'like', "%{$search}%")
                    ->orWhere('meter_no', 'like', "%{$search}%");
            });
        }

        // Filter by customer type
        if ($request->filled('customer_type')) {
            $query->where('customer_type', $request->customer_type);
        }

        // Pagination
        $perPage = min((int) $request->input('per_page', 20), 100);
        $customers = $query->orderBy('name')->paginate($perPage);

        return response()->json([
            'data' => $customers->map(function ($customer) {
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
                    'last_reading' => $customer->meterReadings()->latest()->first()?->current_reading,
                    'updated_at' => $customer->updated_at->format('Y-m-d H:i:s'),
                ];
            }),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
        ]);
    }

    /**
     * Get single customer details
     */
    public function show(Request $request, $id)
    {
        $customer = Customer::where('biller_id', $request->user()->tenant_id)
            ->with(['meterReadings' => function ($query) {
                $query->latest()->limit(5);
            }])
            ->findOrFail($id);

        return response()->json([
            'data' => [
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
                'meter_change_reason' => $customer->meter_change_reason,
                'recent_readings' => $customer->meterReadings->map(function ($reading) {
                    return [
                        'id' => $reading->id,
                        'current_reading' => $reading->current_reading,
                        'previous_reading' => $reading->previous_reading,
                        'consumption' => $reading->consumption,
                        'reading_date' => $reading->reading_date->format('Y-m-d'),
                        'status' => $reading->status,
                    ];
                }),
                'updated_at' => $customer->updated_at->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    /**
     * Sync customers - return customers updated since given timestamp
     */
    public function sync(Request $request)
    {
        $request->validate([
            'since' => 'nullable|date',
            'limit' => 'nullable|integer|max:1000',
        ]);

        $query = Customer::where('biller_id', $request->user()->tenant_id);

        if ($request->filled('since')) {
            $query->where('updated_at', '>=', $request->since);
        }

        $limit = min((int) $request->input('limit', 100), 1000);
        $customers = $query->orderBy('updated_at')->limit($limit)->get();

        return response()->json([
            'data' => $customers->map(function ($customer) {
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
                    'meter_change_reason' => $customer->meter_change_reason,
                    'updated_at' => $customer->updated_at->format('Y-m-d H:i:s'),
                    'deleted_at' => $customer->deleted_at?->format('Y-m-d H:i:s'),
                ];
            }),
            'meta' => [
                'synced_at' => now()->format('Y-m-d H:i:s'),
                'count' => $customers->count(),
                'has_more' => $customers->count() >= $limit,
            ],
        ]);
    }
}
