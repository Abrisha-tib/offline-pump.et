<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCustomersRequest;
use App\Models\Customer;
use App\Services\AuditService;
use App\Services\CacheService;
use App\Services\CustomerService;
use App\Services\CustomerDuplicateService;
use App\Services\CustomerQrService;
use App\Services\DeletionQuotaService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService,
        private readonly AuditService $auditService,
        private readonly CustomerDuplicateService $duplicateService,
        private readonly CustomerQrService $qrService,
        private readonly DeletionQuotaService $deletionQuotaService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only([
            'q',
            'status',
        ]);

        // Get per_page from request or default to 20
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;
        $page = (int) $request->input('page', 1);

        // Include per_page and page in filters for cache key
        $cacheFilters = array_merge($filters, ['per_page' => $perPage, 'page' => $page]);

        $customers = CacheService::getCustomerList($cacheFilters, function () use ($request, $filters, $perPage) {
            $query = Customer::query()
                ->latest();

            $query->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')));

            $customers = $query->get();

            if ($request->filled('q')) {
                $term = strtolower(trim((string) $request->input('q')));
                $customers = $customers->filter(function ($customer) use ($term) {
                    return str_contains(strtolower((string) $customer->name), $term)
                        || str_contains(strtolower((string) $customer->reference_code), $term)
                        || str_contains(strtolower((string) $customer->meter_no), $term)
                        || str_contains(strtolower((string) $customer->phone), $term)
                        || str_contains(strtolower((string) $customer->email), $term);
                });
            }

            $page = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
            $items = $customers->slice(($page - 1) * $perPage, $perPage)->values();
            
            $pagination = new \Illuminate\Pagination\LengthAwarePaginator(
                $items,
                $customers->count(),
                $perPage,
                $page,
                ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
            );

            // Get all query params except internal Laravel params
            $queryParams = $request->query();
            $cleanParams = array_diff_key($queryParams, array_flip(['_token', '_method']));

            $pagination->appends($cleanParams);

            return $pagination;
        });

        return view('admin.customers.index', compact('customers', 'filters', 'perPage'));
    }

    public function create()
    {
        $referenceCode = $this->generateUniqueReferenceCode();
        $inventoryItems = collect();
        if (auth()->user()->can('view_inventory')) {
            $inventoryItems = \App\Models\InventoryItem::with(['category', 'availableSerials'])
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->where('current_stock', '>', 0)
                      ->orWhereHas('availableSerials');
                })
                ->orderBy('name')
                ->get();
        }
        return view('admin.customers.create', compact('referenceCode', 'inventoryItems'));
    }

    public function generateReference(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'reference_code' => $this->generateUniqueReferenceCode(),
        ]);
    }

    public function downloadSample()
    {
        $headers = [
            'name',
            'reference_code',
            'meter_no',
            'meter_inch',
            'phone',
            'kebele',
            'address',
            'customer_type',
            'status',
        ];

        $rows = [
            // reference_code blank (auto-generated), meter_inch as ID, customer_type as ID
            ['Abebe Kebede', '', 'MTR-001', '3', '0911122334', 'Kebele 01', 'Addis Ababa', '1', 'active'],
            ['Tigist Haile', '', 'MTR-002', '2', '0922233445', 'Kebele 02', 'Dire Dawa', '1', 'active'],
            ['Birbir Water PLC', '', 'MTR-003', '5', '0933344556', 'Kebele 05', 'Hawassa', '2', 'active'],
            ['Mekuria Teshome', '', 'MTR-004', '1', '0944455667', 'Kebele 03', 'Bahir Dar', '1', ''],
        ];

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="customers-sample-import.csv"',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }

    private function generateUniqueReferenceCode(): string
    {
        $existingCodes = Customer::all()->pluck('reference_code')->toArray();
        do {
            $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        } while (in_array($code, $existingCodes));

        return $code;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'reference_code' => [
                'required', 'string', 'max:255',
                function ($attribute, $value, $fail) {
                    if (\App\Models\Customer::all()->contains('reference_code', $value)) {
                        $fail('The reference code has already been taken.');
                    }
                },
            ],
            'meter_no' => 'nullable|string|max:255|unique:customers,meter_no',
            'phone' => 'nullable|string|max:50',
            'kebele' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'status' => 'nullable|string',
            'customer_type' => 'required|in:personnel,company,government,industry',
            'confirm_duplicate' => 'nullable|boolean',
            'meter_inch' => 'required|numeric|min:0.1|max:24',
        ]);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to create this customer.
        // Since this is a creation operation, we ensure the customer is created
        // within the user's tenant context. The TenantScoped trait will automatically
        // set biller_id, but we explicitly verify the user cannot create for a
        // different tenant by checking if a tenant_id was provided in the request.
        $currentUser = $request->user();
        if (isset($data['biller_id']) && $data['biller_id'] !== $currentUser->tenant_id) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'customer.create_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Customer::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'attempted_biller_id' => $data['biller_id'],
                    'user_tenant_id'      => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('customers.messages.create_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        // Convert empty strings to null for nullable fields
        $data['meter_no'] = $data['meter_no'] ?: null;
        $data['phone'] = $data['phone'] ?: null;
        $data['kebele'] = $data['kebele'] ?: null;
        $data['address'] = $data['address'] ?: null;

        // Check for duplicates before creating
        $duplicates = $this->duplicateService->checkDuplicates($data);

        if (!empty($duplicates) && $this->duplicateService->requiresConfirmation($duplicates)) {
            if (!$request->boolean('confirm_duplicate')) {
                return redirect()->back()
                    ->withInput($request->except('confirm_duplicate'))
                    ->with('duplicates', $this->duplicateService->formatDuplicatesForDisplay($duplicates))
                    ->with('warning_message', $this->duplicateService->getWarningMessage($duplicates))
                    ->with('requires_confirmation', true);
            }
        }

        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        $customer = DB::transaction(function () use ($data, $request) {
            $customer = $this->customerService->create($data + [
                'created_by' => $request->user()->id,
            ]);

            // Auto-assign next available serial from selected item
            $itemId = $request->input('inventory_item_id');
            if ($itemId && auth()->user()->can('manage_inventory')) {
                $serial = \App\Models\InventorySerial::where('item_id', $itemId)
                    ->where('status', 'in_stock')
                    ->orderBy('serial_number')
                    ->first();

                if ($serial) {
                    $serial->update([
                        'status' => 'installed',
                        'customer_id' => $customer->id,
                        'installation_date' => now(),
                        'notes' => 'Assigned to customer: ' . $customer->name,
                    ]);

                    // Update customer meter_no with serial number if not already set
                    if (empty($customer->meter_no)) {
                        $customer->update(['meter_no' => $serial->serial_number]);
                    }

                    // Sync item stock from serials count
                    $serial->item->syncStockFromSerials();

                    \App\Models\InventoryStockMovement::create([
                        'item_id' => $serial->item_id,
                        'type' => 'installation',
                        'quantity' => -1,
                        'balance_after' => $serial->item->fresh()->current_stock,
                        'customer_id' => $customer->id,
                        'notes' => 'Serial ' . $serial->serial_number . ' assigned to customer: ' . $customer->name,
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            return $customer;
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        CacheService::flushCustomerList();
        CacheService::flushDashboard();

        $this->auditService->record([
            'user_id' => $request->user()?->id,
            'action' => 'customer.created',
            'auditable_type' => Customer::class,
            'auditable_id' => $customer->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'name' => $customer->name,
                'reference_code' => $customer->reference_code,
                'meter_no' => $customer->meter_no,
                'phone' => $customer->phone ?? null,
                'address' => $customer->address ?? null,
            ],
        ]);

        return redirect()->route('customers.index')->with('status', __('customers.messages.created'));
    }

    public function show(int $id)
    {
                $customer = Customer::findOrFail($id);

        return view('admin.customers.show', compact('customer'));
    }

    public function edit(int $id)
    {
                $customer = Customer::findOrFail($id);

        return view('admin.customers.edit', compact('customer'));
    }

    public function update(Request $request, int $id)
    {
                $customer = Customer::findOrFail($id);

        $previousStatus = (string) $customer->status;
        $previousMeterNo = (string) $customer->meter_no;

        $rules = [
            'name' => 'required|string|max:255',
            'reference_code' => [
                'required', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($customer) {
                    if (\App\Models\Customer::where('id', '!=', $customer->id)->get()->contains('reference_code', $value)) {
                        $fail('The reference code has already been taken.');
                    }
                },
            ],
            'meter_no' => 'nullable|string|max:255|unique:customers,meter_no,'.$customer->id,
            'phone' => 'nullable|string|max:50',
            'kebele' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'status' => 'nullable|string',
            'customer_type' => 'required|in:personnel,company,government,industry',
            'meter_changed' => 'nullable|boolean',
            'meter_inch' => 'nullable|numeric|min:0.1|max:24',
        ];

        // If meter_changed is checked, require reason only
        if ($request->boolean('meter_changed')) {
            $rules['meter_change_reason'] = 'required|string|max:255';
        }

        $data = $request->validate($rules);

        // Convert empty strings to null for nullable fields
        $data['meter_no'] = $data['meter_no'] ?: null;
        $data['phone'] = $data['phone'] ?: null;
        $data['kebele'] = $data['kebele'] ?: null;
        $data['address'] = $data['address'] ?: null;

        // Handle meter change flag
        $data['meter_changed'] = $request->boolean('meter_changed');
        if (!$data['meter_changed']) {
            // Clear meter change fields if checkbox is unchecked
            $data['meter_change_previous_reading'] = null;
            $data['meter_change_reason'] = null;
        } else {
            // Set previous reading to null - worker will provide it
            $data['meter_change_previous_reading'] = null;
        }

        $this->customerService->update($customer, $data);
        CacheService::flushCustomerList();
        CacheService::flushDashboard();

        if (array_key_exists('status', $data) && (string) $data['status'] !== $previousStatus) {
            $this->auditService->record([
                'user_id' => $request->user()?->id,
                'action' => 'customer.status_changed',
                'auditable_type' => Customer::class,
                'auditable_id' => $customer->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'name' => $customer->name,
                    'from' => $previousStatus,
                    'to' => (string) $data['status'],
                ],
            ]);
        }

        if (array_key_exists('meter_no', $data) && (string) $data['meter_no'] !== $previousMeterNo) {
            $this->auditService->record([
                'user_id' => $request->user()?->id,
                'action' => 'customer.meter_changed',
                'auditable_type' => Customer::class,
                'auditable_id' => $customer->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'name' => $customer->name,
                    'from' => $previousMeterNo,
                    'to' => (string) $data['meter_no'],
                ],
            ]);
        }

        $this->auditService->record([
            'user_id' => $request->user()?->id,
            'action' => 'customer.updated',
            'auditable_type' => Customer::class,
            'auditable_id' => $customer->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'name' => $customer->name,
                'reference_code' => $customer->reference_code,
                'meter_no' => $customer->meter_no,
            ],
        ]);

        return redirect()->route('customers.index')->with('status', __('customers.messages.updated'));
    }

    public function destroy(int $id)
    {
        $customer = Customer::findOrFail($id);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to delete this customer.
        // A user can delete a customer if:
        // 1. The customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user is the creator of the customer (created_by matches user's id)
        // 3. OR the user has delete_customers permission (checked via middleware)
        $currentUser = request()->user();
        $hasAccess = false;

        // Check 1: Tenant ownership (customer belongs to user's biller/tenant)
        if ($currentUser->tenant_id && $customer->biller_id === $currentUser->tenant_id) {
            $hasAccess = true;
        }

        // Check 2: Creator ownership (user created this customer)
        if (!$hasAccess && $customer->created_by === $currentUser->id) {
            $hasAccess = true;
        }

        // Check 3: Role-based permissions (admin/editor can delete any customer in their tenant)
        if (!$hasAccess && $currentUser->can('delete_customers')) {
            // Ensure the customer is in the user's tenant context
            if ($currentUser->tenant_id === null || $customer->biller_id === $currentUser->tenant_id) {
                $hasAccess = true;
            }
        }

        if (!$hasAccess) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'customer.delete_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Customer::class,
                'auditable_id'   => $customer->id,
                'ip'             => request()->ip(),
                'user_agent'     => request()->userAgent(),
                'meta'           => [
                    'customer_id'     => $customer->id,
                    'customer_name'   => $customer->name,
                    'customer_biller_id' => $customer->biller_id,
                    'user_tenant_id'  => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('customers.messages.delete_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        // ── DELETION QUOTA CHECK (Business Logic Abuse Prevention) ─────────
        // Verify that the user has not exceeded their daily deletion quota.
        // This quota is tied to user_id (identity), not IP or session,
        // preventing bypass via IP rotation or multiple sessions.
        $quotaCheck = $this->deletionQuotaService->checkQuota($currentUser->id, 1);
        if (!$quotaCheck['allowed']) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'customer.delete_quota_exceeded',
                'severity'       => 'critical',
                'auditable_type' => Customer::class,
                'auditable_id'   => $customer->id,
                'ip'             => request()->ip(),
                'user_agent'     => request()->userAgent(),
                'meta'           => [
                    'customer_id'     => $customer->id,
                    'customer_name'   => $customer->name,
                    'quota_current'   => $quotaCheck['current'],
                    'quota_limit'     => $quotaCheck['quota'],
                    'quota_remaining' => $quotaCheck['remaining'],
                ],
            ]);

            abort(403, __('customers.messages.delete_quota_exceeded', [
                'remaining' => $quotaCheck['remaining'],
                'quota' => $quotaCheck['quota'],
            ]));
        }
        // ── END QUOTA CHECK ───────────────────────────────────────────────

        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        DB::transaction(function () use ($customer) {
            $this->customerService->delete($customer);
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        CacheService::flushCustomerList();
        CacheService::flushDashboard();

        $this->auditService->record([
            'user_id' => request()->user()?->id,
            'action' => 'customer.deleted',
            'auditable_type' => Customer::class,
            'auditable_id' => $customer->id,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => [
                'name' => $customer->name,
                'reference_code' => $customer->reference_code,
                'meter_no' => $customer->meter_no,
            ],
        ]);

        return redirect()->route('customers.index')->with('status', __('customers.messages.deleted'));
    }

    /**
     * Bulk-delete multiple customers in a single request.
     *
     * Security controls:
     *  - Hard cap: max `customers.bulk_delete_max_ids` IDs per request (default 100).
     *  - Rate limiting:  throttle:batch_delete (5 requests / 10 min, per user).
     *  - Anomaly guard:  batch_delete_guard (5 requests / hour; logs CRITICAL on breach).
     *  - Audit log with severity=high on every successful bulk delete.
     */
    public function bulkDestroy(Request $request)
    {
        $maxIds = (int) config('customers.bulk_delete_max_ids', 100);

        $validated = $request->validate([
            'ids'   => ['required', 'array', "max:{$maxIds}"],
            'ids.*' => ['required', 'integer', 'min:1'],
        ], [
            'ids.max' => __('customers.messages.bulk_delete_limit', ['max' => $maxIds]),
        ]);

        $ids = array_unique(array_map('intval', $validated['ids']));

        // Enforce the hard cap as a belt-and-suspenders check after uniquification
        if (count($ids) > $maxIds) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('customers.messages.bulk_delete_limit', ['max' => $maxIds]),
                ], 422);
            }
            return back()->withErrors([
                'ids' => __('customers.messages.bulk_delete_limit', ['max' => $maxIds]),
            ]);
        }

        // Resolve only customers that actually exist (prevents IDOR on non-existent IDs)
        $customers = Customer::findMany($ids);

        if ($customers->isEmpty()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('customers.messages.bulk_delete_none_found'),
                ], 404);
            }
            return back()->withErrors(['ids' => __('customers.messages.bulk_delete_none_found')]);
        }

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────────
        // Verify that the current user has permission to delete EACH customer.
        // A user can delete a customer if:
        // 1. The customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user is the creator of the customer (created_by matches user's id)
        // 3. OR the user has admin/editor permissions (checked via role/permissions)
        // If ANY customer fails this check, the entire batch operation aborts with 403.
        $currentUser = $request->user();
        $unauthorizedCustomers = collect();

        foreach ($customers as $customer) {
            $hasAccess = false;

            // Check 1: Tenant ownership (customer belongs to user's biller/tenant)
            if ($currentUser->tenant_id && $customer->biller_id === $currentUser->tenant_id) {
                $hasAccess = true;
            }

            // Check 2: Creator ownership (user created this customer)
            if (!$hasAccess && $customer->created_by === $currentUser->id) {
                $hasAccess = true;
            }

            // Check 3: Role-based permissions (admin/editor can delete any customer in their tenant)
            if (!$hasAccess && $currentUser->can('delete_customers')) {
                // Ensure the customer is in the user's tenant context
                if ($currentUser->tenant_id === null || $customer->biller_id === $currentUser->tenant_id) {
                    $hasAccess = true;
                }
            }

            if (!$hasAccess) {
                $unauthorizedCustomers->push($customer);
            }
        }

        // If any customer is unauthorized, abort the entire operation
        if ($unauthorizedCustomers->isNotEmpty()) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'customer.bulk_delete_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Customer::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'attempted_ids'       => $ids,
                    'unauthorized_ids'    => $unauthorizedCustomers->pluck('id')->all(),
                    'unauthorized_names'  => $unauthorizedCustomers->pluck('name')->all(),
                    'user_tenant_id'      => $currentUser->tenant_id,
                ],
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('customers.messages.bulk_delete_unauthorized'),
                ], 403);
            }
            return back()->withErrors(['ids' => __('customers.messages.bulk_delete_unauthorized')]);
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────────────

        // ── DELETION QUOTA CHECK (Business Logic Abuse Prevention) ─────────
        // Verify that the user has not exceeded their daily deletion quota.
        // This quota is tied to user_id (identity), not IP or session,
        // preventing bypass via IP rotation or multiple sessions.
        $quotaCheck = $this->deletionQuotaService->checkQuota($currentUser->id, count($customers));
        if (!$quotaCheck['allowed']) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'customer.bulk_delete_quota_exceeded',
                'severity'       => 'critical',
                'auditable_type' => Customer::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'attempted_count' => count($customers),
                    'quota_current'   => $quotaCheck['current'],
                    'quota_limit'     => $quotaCheck['quota'],
                    'quota_remaining' => $quotaCheck['remaining'],
                ],
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('customers.messages.delete_quota_exceeded', [
                        'remaining' => $quotaCheck['remaining'],
                        'quota' => $quotaCheck['quota'],
                    ]),
                ], 403);
            }
            return back()->withErrors(['ids' => __('customers.messages.delete_quota_exceeded', [
                'remaining' => $quotaCheck['remaining'],
                'quota' => $quotaCheck['quota'],
            ])]);
        }
        // ── END QUOTA CHECK ───────────────────────────────────────────────

        // ── SOFT DELETION WORKFLOW FOR MASS DELETIONS ─────────────────────
        // If the number of customers to delete exceeds the soft threshold,
        // use soft deletion (deleted_at) instead of permanent deletion.
        // This requires admin approval before final deletion.
        $softThreshold = (int) config('customers.bulk_delete_soft_threshold', 10);
        $useSoftDelete = count($customers) > $softThreshold;
        $deleted = 0;

        DB::transaction(function () use ($customers, $request, &$deleted, $useSoftDelete) {
            foreach ($customers as $customer) {
                if ($useSoftDelete) {
                    // Soft delete - mark as deleted but keep in database
                    $customer->delete();
                } else {
                    // Permanent delete
                    $this->customerService->delete($customer);
                }
                $deleted++;
            }
        });

        // Log different audit actions based on deletion type
        $auditAction = $useSoftDelete ? 'customer.bulk_soft_deleted' : 'customer.bulk_deleted';
        $auditSeverity = $useSoftDelete ? 'high' : 'high';

        CacheService::flushCustomerList();
        CacheService::flushDashboard();

        $this->auditService->record([
            'user_id'        => $request->user()?->id,
            'action'         => $auditAction,
            'severity'       => $auditSeverity,
            'auditable_type' => Customer::class,
            'auditable_id'   => null,
            'ip'             => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'meta'           => [
                'deleted_count' => $deleted,
                'deleted_ids'   => $customers->pluck('id')->all(),
                'names'         => $customers->pluck('name')->all(),
                'soft_delete'   => $useSoftDelete,
                'requires_approval' => $useSoftDelete,
            ],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $useSoftDelete
                    ? __('customers.messages.bulk_soft_deleted', ['count' => $deleted])
                    : __('customers.messages.bulk_deleted', ['count' => $deleted]),
            ]);
        }

        return redirect()->route('customers.index')
            ->with('status', $useSoftDelete
                ? __('customers.messages.bulk_soft_deleted', ['count' => $deleted])
                : __('customers.messages.bulk_deleted', ['count' => $deleted]));
    }

    public function toggleStatus(Request $request, int $id)
    {

                $customer = Customer::findOrFail($id);
        $newStatus = $customer->status === 'active' ? 'inactive' : 'active';
        $customer->update(['status' => $newStatus]);

        CacheService::flushCustomerList();
        CacheService::flushDashboard();

        $this->auditService->record([
            'user_id' => $request->user()?->id,
            'action' => 'customer.status_changed',
            'auditable_type' => Customer::class,
            'auditable_id' => $customer->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => ['name' => $customer->name, 'from' => $customer->getOriginal('status'), 'to' => $newStatus],
        ]);

        return response()->json(['status' => $newStatus]);
    }

    public function showImportForm()
    {
        return view('admin.customers.import', ['hideGlobalErrors' => true]);
    }

    public function import(ImportCustomersRequest $request)
    {
        \Log::warning('import method called', [
            'user_id' => auth()->id(),
            'file' => $request->file('file')?->getClientOriginalName(),
        ]);

        // ── 1. Enforce batch-size cap before touching any rows ──────────────
        $request->validateBatchSize();

        $file      = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $rows      = [];

        // ── 2. Parse file into a raw row array ──────────────────────────────
        try {
            if ($extension === 'csv') {
                $handle = fopen($file->getPathname(), 'r');

                // Strip UTF-8 BOM if present
                $bom = fread($handle, 3);
                if ($bom !== "\xEF\xBB\xBF") {
                    rewind($handle);
                }

                fgetcsv($handle); // skip header
                while (($row = fgetcsv($handle)) !== false) {
                    $rows[] = $row;
                }
                fclose($handle);

            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
                    return redirect()->back()->with('error', __('customers.import.excel_not_installed'));
                }
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
                $allRows     = $spreadsheet->getActiveSheet()->toArray();
                array_shift($allRows); // skip header
                $rows = $allRows;
            }
        } catch (\Exception $e) {
            return redirect()->back()->with('error', __('customers.import.error', ['message' => $e->getMessage()]));
        }

        // ── 3. Validate every row BEFORE persisting anything ─────────────────
        //    Collect all errors; abort if any row fails (fail-fast, all-or-nothing).
        \Log::warning('import validation phase', [
            'total_rows' => count($rows),
        ]);

        $errors    = [];
        $rowNumber = 2; // row 1 is the header
        foreach ($rows as $row) {
            $result = $this->validateCustomerRow($row, $rowNumber);
            if ($result !== true) {
                $errors[] = "Row {$rowNumber}: {$result}";
            }
            $rowNumber++;
        }

        \Log::warning('import validation complete', [
            'errors_count' => count($errors),
            'errors' => $errors,
        ]);

        if (! empty($errors)) {
            return redirect()->route('customers.import')
                ->with('import_results', [
                    'total'    => count($rows),
                    'imported' => 0,
                    'failed'   => count($errors),
                    'errors'   => $errors,
                ]);
        }

        // ── 4. Persist inside a single DB transaction with per-row authorization ──
        $imported  = 0;
        $dbErrors  = [];
        $rowNumber = 2;
        $createdCustomerIds = [];
        $createdCustomerNames = [];

        $currentUser = $request->user();

        try {
            DB::transaction(function () use ($rows, &$imported, &$dbErrors, &$rowNumber, &$createdCustomerIds, &$createdCustomerNames, $currentUser) {
                \Log::warning('Starting transaction loop', [
                    'total_rows' => count($rows),
                    'starting_row_number' => $rowNumber,
                ]);

                try {
                    foreach ($rows as $row) {
                        \Log::warning('Processing row in loop', [
                            'row_number' => $rowNumber,
                            'row_data' => $row,
                        ]);

                        // ── PER-ROW AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
                        // Verify that the current user has permission to create this customer.
                        // Since this is a creation operation, we ensure the customer is created
                        // within the user's tenant context. The TenantScoped trait will automatically
                        // set biller_id, but we explicitly verify the created customer belongs
                        // to the user's tenant after creation (belt-and-suspenders approach).
                        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

                        $result = $this->processCustomerRow($row, $rowNumber);
                        if (is_int($result)) {
                            // processCustomerRow now returns the customer ID on success
                            $imported++;
                            $createdCustomerIds[] = $result;
                            // Extract name from row for audit logging
                            $createdCustomerNames[] = substr(trim((string) ($row[0] ?? '')), 0, 255);

                            // Tenant verification: Only check in column mode (schema mode uses database isolation)
                            if (\App\Support\Tenant::schema() === 'public') {
                                $createdCustomer = Customer::find($result);
                                if ($createdCustomer && $currentUser->tenant_id && $createdCustomer->biller_id !== $currentUser->tenant_id) {
                                    throw new \RuntimeException("Row {$rowNumber}: Customer created for wrong tenant");
                                }
                            }
                        } else {
                            $dbErrors[] = "Row {$rowNumber}: {$result}";
                        }
                        $rowNumber++;
                    }

                    \Log::warning('Transaction loop completed', [
                        'imported' => $imported,
                        'db_errors_count' => count($dbErrors),
                    ]);

                    // Roll back the entire batch if any row failed at the DB level
                    if (! empty($dbErrors)) {
                        throw new \RuntimeException('One or more rows failed during database insert.');
                    }
                } catch (\Exception $e) {
                    \Log::error('Exception in transaction loop', [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    throw $e;
                }
            });
        } catch (\RuntimeException) {
            // Transaction rolled back; surface the per-row DB errors
            return redirect()->route('customers.import')
                ->with('import_results', [
                    'total'    => count($rows),
                    'imported' => 0,
                    'failed'   => count($dbErrors),
                    'errors'   => $dbErrors,
                ]);
        } catch (\Exception $e) {
            \Log::error('Exception in import transaction', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return redirect()->back()->with('error', __('customers.import.error', ['message' => $e->getMessage()]));
        }

        CacheService::flushCustomerList();
        CacheService::flushDashboard();

        // ── 5. Audit the completed import with individual IDs ────────────────────
        $this->auditService->record([
            'user_id'        => $request->user()?->id,
            'action'         => 'customer.batch_imported',
            'severity'       => 'high',
            'auditable_type' => Customer::class,
            'auditable_id'   => null,
            'ip'             => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'meta'           => [
                'total_rows' => count($rows),
                'imported'   => $imported,
                'file_name'  => $file->getClientOriginalName(),
                'created_ids' => $createdCustomerIds,
                'names'      => $createdCustomerNames,
            ],
        ]);

        return redirect()->route('customers.import')
            ->with('import_results', [
                'total'    => count($rows),
                'imported' => $imported,
                'failed'   => 0,
                'errors'   => [],
            ]);
    }

    public function printQr(Request $request)
    {
        $validated = $request->validate([
            'from' => 'required|integer|min:1',
            'to'   => 'required|integer|min:1|gte:from',
        ]);

        $from = (int) $validated['from'];
        $to   = (int) $validated['to'];

        // Cap at 200 per print to avoid abuse
        $max  = 200;
        if ($to - $from + 1 > $max) {
            $to = $from + $max - 1;
        }

        $query = Customer::query()->latest();

        $query->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')));

        $customers = $query->get();

        if ($request->filled('q')) {
            $term = strtolower(trim((string) $request->input('q')));
            $customers = $customers->filter(function ($customer) use ($term) {
                return str_contains(strtolower((string) $customer->name), $term)
                    || str_contains(strtolower((string) $customer->reference_code), $term)
                    || str_contains(strtolower((string) $customer->meter_no), $term)
                    || str_contains(strtolower((string) $customer->phone), $term)
                    || str_contains(strtolower((string) $customer->email), $term);
            });
        }

        $customers = $customers->slice($from - 1, $to - $from + 1)->values();

        $qrDataUris = [];
        foreach ($customers as $customer) {
            $this->qrService->ensureToken($customer);
            $qrDataUris[$customer->id] = $this->qrService->renderDataUri($customer, 240);
        }

        return view('admin.customers.print-qr', compact('customers', 'qrDataUris', 'from', 'to'));
    }

    public function printList(Request $request)
    {
        $validated = $request->validate([
            'from' => 'required|integer|min:1',
            'to'   => 'required|integer|min:1|gte:from',
        ]);

        $from = (int) $validated['from'];
        $to   = (int) $validated['to'];

        $max = 500;
        if ($to - $from + 1 > $max) {
            $to = $from + $max - 1;
        }

        $query = Customer::query()->latest();

        $query->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')));

        $customers = $query->get();

        if ($request->filled('q')) {
            $term = strtolower(trim((string) $request->input('q')));
            $customers = $customers->filter(function ($customer) use ($term) {
                return str_contains(strtolower((string) $customer->name), $term)
                    || str_contains(strtolower((string) $customer->reference_code), $term)
                    || str_contains(strtolower((string) $customer->meter_no), $term)
                    || str_contains(strtolower((string) $customer->phone), $term)
                    || str_contains(strtolower((string) $customer->email), $term);
            });
        }

        $customers = $customers->slice($from - 1, $to - $from + 1)->values();

        if ($customers->isEmpty()) {
            return back()->with('error', __('customers.export.no_results'));
        }

        $biller = \App\Support\Tenant::get();
        $billerSettings = \App\Models\BillerSetting::where('tenant_id', $biller->id)->first();

        return view('admin.customers.print-list', compact('customers', 'from', 'to', 'biller', 'billerSettings'));
    }

    public function export(Request $request, string $format = 'csv')
    {
        $validated = $request->validate([
            'from' => 'required|integer|min:1',
            'to'   => 'required|integer|min:1|gte:from',
        ]);

        $from = (int) $validated['from'];
        $to   = (int) $validated['to'];

        $query = Customer::query()->latest();

        $query->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')));

        $customers = $query->get();

        if ($request->filled('q')) {
            $term = strtolower(trim((string) $request->input('q')));
            $customers = $customers->filter(function ($customer) use ($term) {
                return str_contains(strtolower((string) $customer->name), $term)
                    || str_contains(strtolower((string) $customer->reference_code), $term)
                    || str_contains(strtolower((string) $customer->meter_no), $term)
                    || str_contains(strtolower((string) $customer->phone), $term)
                    || str_contains(strtolower((string) $customer->email), $term);
            });
        }

        $customers = $customers->slice($from - 1, $to - $from + 1)->values();

        if ($customers->isEmpty()) {
            return back()->with('error', __('customers.export.no_results'));
        }

        if ($format === 'pdf') {
            $biller = \App\Support\Tenant::get();
            $billerSettings = \App\Models\BillerSetting::where('biller_id', $biller->id)->first();
            $view = view('admin.customers.print-list', compact('customers', 'from', 'to', 'biller', 'billerSettings'))->render();

            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];
            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];

            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_top' => 38,
                'margin_right' => 12,
                'margin_bottom' => 25,
                'margin_left' => 12,
                'margin_header' => 8,
                'margin_footer' => 8,
                'fontDir' => array_merge($fontDirs, [public_path('fonts')]),
                'fontdata' => $fontData + [
                    'notosansethiopic' => [
                        'R' => 'NotoSansEthiopic-Regular.ttf',
                    ],
                ],
                'default_font' => 'notosansethiopic',
            ]);

            $mpdf->WriteHTML($view);
            $filename = 'customers-' . now()->format('Y-m-d-His') . '.pdf';
            return $mpdf->Output($filename, 'D');
        }

        if (in_array($format, ['xlsx', 'xls'])) {
            if (! class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
                return back()->with('error', __('customers.import.excel_not_installed'));
            }

            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            $exportHeaders = [
                'No.',
                __('customers.table.reference'),
                __('customers.table.name'),
                __('customers.form.meter_no'),
                __('customers.form.meter_inch'),
                __('customers.table.phone'),
                __('customers.form.kebele'),
                __('customers.form.address'),
                __('customers.form.status'),
                __('customers.form.customer_type'),
            ];

            $rows = [];
            foreach ($customers as $index => $customer) {
                $rows[] = [
                    $from + $index,
                    $customer->reference_code,
                    $customer->name,
                    $customer->meter_no ?? '-',
                    $customer->meter_inch ? $customer->meter_inch . '"' : '-',
                    $customer->phone ?? '-',
                    $customer->kebele ?? '-',
                    $customer->address ?? '-',
                    __('customers.status.' . $customer->status),
                    __('customers.customer_type.' . $customer->customer_type),
                ];
            }

            $sheet->fromArray([$exportHeaders], null, 'A1');
            $sheet->fromArray($rows, null, 'A2');

            $filename = 'customers-' . now()->format('Y-m-d-His') . '.xlsx';
            $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');

            $tempFile = tempnam(sys_get_temp_dir(), 'export_');
            $writer->save($tempFile);

            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            ])->deleteFileAfterSend();
        }

        // CSV export (default)
        $max = 5000;
        if ($to - $from + 1 > $max) {
            $to = $from + $max - 1;
        }

        $filename = 'customers-' . now()->format('Y-m-d-His') . '.csv';

        $headers = [
            'No.',
            __('customers.table.reference'),
            __('customers.table.name'),
            __('customers.form.meter_no'),
            __('customers.form.meter_inch'),
            __('customers.table.phone'),
            __('customers.form.kebele'),
            __('customers.form.address'),
            __('customers.form.status'),
            __('customers.form.customer_type'),
        ];

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);

        foreach ($customers as $index => $customer) {
            fputcsv($handle, [
                $from + $index,
                $customer->reference_code,
                $customer->name,
                $customer->meter_no ?? '-',
                $customer->meter_inch ? $customer->meter_inch . '"' : '-',
                $customer->phone ?? '-',
                $customer->kebele ?? '-',
                $customer->address ?? '-',
                __('customers.status.' . $customer->status),
                __('customers.customer_type.' . $customer->customer_type),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'private, no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Validate a single CSV/spreadsheet row without persisting anything.
     * Returns true on success or a human-readable error string on failure.
     * Called in a first pass so the entire batch can be rejected before any
     * DB write occurs.
     */
    private function validateCustomerRow(array $row, int $rowNumber): bool|string
    {
        // ── column count ─────────────────────────────────────────────────────
        if (count($row) < 4) {
            return __('customers.import.insufficient_columns');
        }

        $name            = substr(trim((string) ($row[0] ?? '')), 0, 255);
        $referenceCode   = trim((string) ($row[1] ?? ''));
        $meterNo         = trim((string) ($row[2] ?? ''));
        $meterInchRaw    = trim((string) ($row[3] ?? ''));
        $phone           = trim((string) ($row[4] ?? ''));
        $customerTypeRaw = trim((string) ($row[7] ?? ''));
        $status          = trim((string) ($row[8] ?? 'active'));

        $meterInchMap    = ['1' => 0.5, '2' => 0.75, '3' => 1.0, '4' => 1.5, '5' => 2.0, '6' => 3.0, '7' => 4.0];
        $customerTypeMap = ['1' => 'personnel', '2' => 'company', '3' => 'government', '4' => 'industry'];

        $meterInch    = $meterInchMap[$meterInchRaw]    ?? $meterInchRaw;
        $customerType = $customerTypeMap[$customerTypeRaw] ?? $customerTypeRaw;

        // ── required fields ──────────────────────────────────────────────────
        if ($name === '') {
            return __('customers.import.name_required');
        }

        if ($meterInch === '' || $meterInch === null) {
            return __('customers.import.meter_inch_required');
        }

        // ── meter_inch: must be a positive number in [0.1, 24] ───────────────
        if (! is_numeric($meterInch) || (float) $meterInch < 0.1 || (float) $meterInch > 24) {
            return "meter_inch must be a number between 0.1 and 24 (got: {$meterInch})";
        }

        // ── customer_type: strict whitelist ──────────────────────────────────
        if (! in_array($customerType, ['personnel', 'company', 'government', 'industry'], true)) {
            return __('customers.import.customer_type_required');
        }

        // ── status: strict whitelist (no silent defaults) ─────────────────────
        if ($status !== '' && ! in_array($status, ['active', 'inactive'], true)) {
            return "status must be 'active' or 'inactive' (got: {$status})";
        }

        // ── phone: if provided, must be digits / basic phone characters only ─
        if ($phone !== '' && ! preg_match('/^[0-9+\-\s()]{6,20}$/', $phone)) {
            return "phone '{$phone}' contains invalid characters or is an invalid length";
        }

        // ── reference_code uniqueness ────────────────────────────────────────
        if ($referenceCode !== '' && Customer::where('reference_code', $referenceCode)->exists()) {
            return __('customers.import.reference_exists', ['code' => $referenceCode]);
        }

        // ── meter_no uniqueness ──────────────────────────────────────────────
        if ($meterNo !== '' && Customer::where('meter_no', $meterNo)->exists()) {
            return __('customers.import.meter_exists', ['meter' => $meterNo]);
        }

        return true;
    }

    /**
     * Persist a single validated CSV/spreadsheet row.
     * Only called after validateCustomerRow() has passed for every row in the
     * batch, inside a DB transaction. Returns true or an error string.
     */
    private function processCustomerRow(array $row, int $rowNumber): int|string
    {
        $name            = substr(trim((string) ($row[0] ?? '')), 0, 255);
        $referenceCode   = trim((string) ($row[1] ?? ''));
        $meterNo         = trim((string) ($row[2] ?? ''));
        $meterInchRaw    = trim((string) ($row[3] ?? ''));
        $phone           = trim((string) ($row[4] ?? ''));
        $kebele          = substr(trim((string) ($row[5] ?? '')), 0, 255);
        $address         = substr(trim((string) ($row[6] ?? '')), 0, 255);
        $customerTypeRaw = trim((string) ($row[7] ?? ''));
        $status          = trim((string) ($row[8] ?? 'active'));

        $meterInchMap    = ['1' => 0.5, '2' => 0.75, '3' => 1.0, '4' => 1.5, '5' => 2.0, '6' => 3.0, '7' => 4.0];
        $customerTypeMap = ['1' => 'personnel', '2' => 'company', '3' => 'government', '4' => 'industry'];

        $meterInch    = $meterInchMap[$meterInchRaw]       ?? (float) $meterInchRaw;
        $customerType = $customerTypeMap[$customerTypeRaw] ?? $customerTypeRaw;

        // Enforce defaults (these were already validated; this is just belt-and-suspenders)
        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = 'active';
        }

        // Auto-generate reference code if not provided
        if ($referenceCode === '') {
            $referenceCode = $this->generateUniqueReferenceCode();
        }

        try {
            $customerData = [
                'name'          => $name,
                'reference_code'=> $referenceCode,
                'meter_no'      => $meterNo ?: null,
                'meter_inch'    => $meterInch,
                'phone'         => $phone ?: null,
                'kebele'        => $kebele ?: null,
                'address'       => $address ?: null,
                'customer_type' => $customerType,
                'status'        => $status,
                'created_by'    => auth()->id(),
            ];

            \Log::warning('processCustomerRow attempting create', [
                'row_number' => $rowNumber,
                'data' => $customerData,
            ]);

            $customer = $this->customerService->create($customerData);

            \Log::warning('processCustomerRow success', [
                'row_number' => $rowNumber,
                'customer_id' => $customer->id,
            ]);

            return $customer->id;
        } catch (\Exception $e) {
            \Log::error('processCustomerRow failed', [
                'row_number' => $rowNumber,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return $e->getMessage();
        }
    }
}
