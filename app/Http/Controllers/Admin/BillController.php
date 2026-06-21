<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBillRequest;
use App\Http\Requests\Admin\UpdateBillRequest;
use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\MeterReading;
use App\Services\AuditService;
use App\Services\BehavioralAnomalyService;
use App\Services\BillQuotaService;
use App\Services\BillService;
use App\Services\CacheService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BillController extends Controller
{
    public function __construct(
        private readonly BillService $billService,
        private readonly AuditService $auditService,
        private readonly BillQuotaService $billQuotaService,
        private readonly BehavioralAnomalyService $anomalyService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'month']);

        // Get per_page from request or default to 20
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;
        $page = (int) $request->input('page', 1);

        // Include per_page and page in filters for cache key
        $cacheFilters = array_merge($filters, ['per_page' => $perPage, 'page' => $page]);

        $bills = CacheService::getBillList($cacheFilters, function () use ($request, $perPage) {
                        $query = Bill::with('customer', 'payments')
                ->where('status', '!=', BillStatus::VOIDED->value)
                ->latest();

            $query->when($request->filled('status'), function ($builder) use ($request) {
                $builder->where('status', $request->string('status'));
            });

            if ($request->filled('month')) {
                try {
                    $month = Carbon::createFromFormat('Y-m', $request->string('month'));
                    $query->whereYear('billing_month', $month->year)
                        ->whereMonth('billing_month', $month->month);
                } catch (\Exception $e) {
                    // ignore invalid month format
                }
            }

            $bills = $query->get();

            if ($request->filled('search')) {
                $term = strtolower(trim((string) $request->input('search')));
                $bills = $bills->filter(function ($bill) use ($term) {
                    return $bill->customer && str_contains(strtolower((string) $bill->customer->name), $term);
                });
            }

            $page = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
            $items = $bills->slice(($page - 1) * $perPage, $perPage)->values();
            
            $bills = new \Illuminate\Pagination\LengthAwarePaginator(
                $items,
                $bills->count(),
                $perPage,
                $page,
                ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
            );
            $bills->appends($request->query());

            return $bills;
        });

        return view('admin.bills.index', [
            'bills' => $bills,
            'filters' => $filters,
            'perPage' => $perPage,
        ]);
    }

    public function create()
    {
        $customers = Customer::query()
            ->when(Tenant::id(), fn ($q) => $q->where('biller_id', Tenant::id()))
            ->orderBy('name')
            ->get();

        $customersJson = $customers->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'reference' => $c->reference_code,
                'meter' => $c->meter_no,
                'phone' => $c->phone,
            ];
        })->toJson();

        $biller = auth()->user()->biller;
        $dueDateOffset = $biller?->setting?->due_date_offset_days ?? 15;

        return view('admin.bills.create', compact('customers', 'customersJson', 'dueDateOffset'));
    }

    public function store(StoreBillRequest $request)
    {
        $data = $request->validated();

        $customer = Customer::query()
            ->findOrFail($data['customer_id']);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to create this bill.
        // A user can create a bill if:
        // 1. The customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has create_bills permission (checked via middleware)
        $currentUser = $request->user();
        if ($currentUser->tenant_id && $customer->biller_id !== $currentUser->tenant_id) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'bill.create_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Bill::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'attempted_customer_id' => $customer->id,
                    'customer_biller_id'    => $customer->biller_id,
                    'user_tenant_id'       => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('bills.errors.create_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        // ── BILL QUOTA CHECK (Business Logic Abuse Prevention) ─────────────
        // Verify that the user has not exceeded their daily bill quota.
        // This quota is tied to user_id (identity), not IP or session,
        // preventing bypass via IP rotation or multiple sessions.
        $quotaCheck = $this->billQuotaService->checkQuota($currentUser->id, $currentUser->tenant_id, 1);
        if (!$quotaCheck['allowed']) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'bill.quota_exceeded',
                'severity'       => 'critical',
                'auditable_type' => Bill::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'quota_current'   => $quotaCheck['current'],
                    'quota_limit'     => $quotaCheck['quota'],
                    'quota_remaining' => $quotaCheck['remaining'],
                    'quota_reason'    => $quotaCheck['reason'],
                    'tenant_quota'    => $quotaCheck['tenant'],
                ],
            ]);

            return redirect()->back()
                ->withInput()
                ->withErrors(['amount' => __('bills.errors.quota_exceeded', [
                    'remaining' => $quotaCheck['remaining'],
                    'quota' => $quotaCheck['quota'],
                ])]);
        }
        // ── END QUOTA CHECK ─────────────────────────────────────────────

        // ── MANUAL BILL CREATION APPROVAL WORKFLOW ───────────────────────
        // If the manual bill creation exceeds the threshold, require admin approval.
        // This prevents unauthorized manipulation of bill amounts.
        $manualCreationThreshold = (float) config('bills.manual_creation_approval_threshold', 5000);
        if ($manualCreationThreshold > 0 && isset($data['amount']) && (float) $data['amount'] > $manualCreationThreshold) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'bill.manual_creation_requires_approval',
                'severity'       => 'high',
                'auditable_type' => Bill::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'customer_id' => $customer->id,
                    'amount' => $data['amount'],
                    'threshold' => $manualCreationThreshold,
                ],
            ]);

            return redirect()->back()
                ->withInput()
                ->withErrors(['amount' => __('bills.errors.manual_creation_requires_approval', [
                    'amount' => number_format($data['amount'], 2),
                ])]);
        }
        // ── END APPROVAL WORKFLOW ───────────────────────────────────────

        // ── BEHAVIORAL ANOMALY DETECTION ───────────────────────────────
        // Check for suspicious behavior patterns (multiple accounts from same IP,
        // high action frequency, distributed attack patterns).
        $anomalyCheck = $this->anomalyService->checkAnomaly($request->ip(), $currentUser->id, 'bill.created');
        if ($anomalyCheck['flagged']) {
            // Log the anomaly (already done by the service)
            // Optionally block the request or require additional verification
            return redirect()->back()
                ->withInput()
                ->withErrors(['amount' => __('security.errors.anomaly_detected', [
                    'reason' => $anomalyCheck['reason'],
                ])]);
        }
        // ── END ANOMALY DETECTION ───────────────────────────────────────

        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        try {
            $bill = DB::transaction(function () use ($customer, $data, $request) {
                return $this->billService->assign($customer, $data + ['issued_by' => $request->user()->id]);
            });
            CacheService::flushBillList();
        } catch (\RuntimeException $e) {
            return back()
                ->withErrors(['billing_month' => $e->getMessage()])
                ->withInput();
        }
        // ── END TRANSACTION ─────────────────────────────────────────────────

        $action = $bill->wasRecentlyCreated ? 'bill.created' : 'bill.updated';

        $this->auditService->record([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'auditable_type' => Bill::class,
            'auditable_id' => $bill->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'customer_id' => $bill->customer_id,
                'billing_month' => (string) $bill->billing_month,
                'amount' => $bill->amount,
                'penalty_amount' => $bill->penalty_amount,
                'total_amount' => $bill->total_amount,
                'status' => $bill->status?->value ?? (string) $bill->status,
            ],
        ]);

        return redirect()->route('bills.index')->with('status', $bill->wasRecentlyCreated ? 'Bill created' : 'Bill updated');
    }

    public function show(int $id)
    {
        $bill = Bill::with('customer', 'payments')
            ->findOrFail($id);

        return view('admin.bills.show', compact('bill'));
    }

    public function edit(int $id)
    {
        $bill = Bill::query()
            ->findOrFail($id);

        if ($bill->status === BillStatus::VOIDED) {
            return redirect()->route('bills.index')
                ->with('error', __('bills.messages.cannot_edit_voided'));
        }

        $customers = Customer::query()
            ->orderBy('name')
            ->get();

        return view('admin.bills.edit', compact('bill', 'customers'));
    }

    public function update(UpdateBillRequest $request, int $id)
    {
        $bill = Bill::with('customer')->findOrFail($id);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to update this bill.
        // A user can update a bill if:
        // 1. The bill's customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has edit_bills permission (checked via middleware)
        $currentUser = $request->user();
        $hasAccess = false;

        // Check 1: Tenant ownership (bill's customer belongs to user's biller/tenant)
        if ($currentUser->tenant_id && $bill->customer && $bill->customer->biller_id === $currentUser->tenant_id) {
            $hasAccess = true;
        }

        // Check 2: Role-based permissions (admin/editor can update any bill in their tenant)
        if (!$hasAccess && $currentUser->can('edit_bills')) {
            if ($currentUser->tenant_id === null || ($bill->customer && $bill->customer->biller_id === $currentUser->tenant_id)) {
                $hasAccess = true;
            }
        }

        if (!$hasAccess) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'bill.update_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Bill::class,
                'auditable_id'   => $bill->id,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'bill_id' => $bill->id,
                    'customer_id' => $bill->customer_id,
                    'customer_biller_id' => $bill->customer?->biller_id,
                    'user_tenant_id' => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('bills.errors.update_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        if ($bill->status === BillStatus::VOIDED) {
            return redirect()->route('bills.index')
                ->with('error', __('bills.messages.cannot_edit_voided'));
        }

        $previousStatus = $bill->status instanceof \BackedEnum ? $bill->status->value : (string) $bill->status;
        $previousPenalty = (float) ($bill->penalty_amount ?? 0);
        $data = $request->validated();

        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        DB::transaction(function () use ($bill, $data) {
            $bill->fill($data);
            $bill->total_amount = $bill->amount + ($bill->penalty_amount ?? 0);
            $this->billService->update($bill, $bill->getAttributes());
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        CacheService::flushBillList();

        if (array_key_exists('status', $data) && (string) $data['status'] !== $previousStatus) {
            $this->auditService->record([
                'user_id' => $request->user()?->id,
                'action' => 'bill.status_changed',
                'auditable_type' => Bill::class,
                'auditable_id' => $bill->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'from' => $previousStatus,
                    'to' => (string) $data['status'],
                ],
            ]);
        }

        if (array_key_exists('penalty_amount', $data) && (float) ($data['penalty_amount'] ?? 0) !== $previousPenalty) {
            $this->auditService->record([
                'user_id' => $request->user()?->id,
                'action' => 'bill.penalty_applied',
                'auditable_type' => Bill::class,
                'auditable_id' => $bill->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'from' => $previousPenalty,
                    'to' => (float) ($data['penalty_amount'] ?? 0),
                ],
            ]);
        }

        $this->auditService->record([
            'user_id' => $request->user()?->id,
            'action' => 'bill.updated',
            'auditable_type' => Bill::class,
            'auditable_id' => $bill->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('bills.index')->with('status', 'Bill updated');
    }

    public function voided(Request $request)
    {
        $filters = $request->only(['search', 'month']);
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

        $bills = Bill::with(['customer', 'voidedBy'])
            ->where('status', BillStatus::VOIDED->value)
            ->latest('voided_at')
            ->when($request->filled('month'), function ($builder) use ($request) {
                try {
                    $month = Carbon::createFromFormat('Y-m', $request->string('month'));
                    $builder->whereYear('billing_month', $month->year)
                        ->whereMonth('billing_month', $month->month);
                } catch (\Exception $e) {
                    // ignore invalid month format
                }
            })
            ->get();

        if ($request->filled('search')) {
            $term = strtolower(trim((string) $request->input('search')));
            $bills = $bills->filter(function ($bill) use ($term) {
                return $bill->customer && str_contains(strtolower((string) $bill->customer->name), $term);
            });
        }

        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
        $items = $bills->slice(($page - 1) * $perPage, $perPage)->values();
        
        $bills = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $bills->count(),
            $perPage,
            $page,
            ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
        );
        $bills->appends($request->query());

        return view('admin.bills.voided', [
            'bills' => $bills,
            'filters' => $filters,
            'perPage' => $perPage,
        ]);
    }

    public function void(Request $request, int $id)
    {
        $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $bill = Bill::with('customer')->findOrFail($id);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to void this bill.
        // A user can void a bill if:
        // 1. The bill's customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has void_bills permission (checked via middleware)
        $currentUser = $request->user();
        $hasAccess = false;

        // Check 1: Tenant ownership (bill's customer belongs to user's biller/tenant)
        if ($currentUser->tenant_id && $bill->customer && $bill->customer->biller_id === $currentUser->tenant_id) {
            $hasAccess = true;
        }

        // Check 2: Role-based permissions (admin/editor can void any bill in their tenant)
        if (!$hasAccess && $currentUser->can('void_bills')) {
            if ($currentUser->tenant_id === null || ($bill->customer && $bill->customer->biller_id === $currentUser->tenant_id)) {
                $hasAccess = true;
            }
        }

        if (!$hasAccess) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'bill.void_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Bill::class,
                'auditable_id'   => $bill->id,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'bill_id' => $bill->id,
                    'customer_id' => $bill->customer_id,
                    'customer_biller_id' => $bill->customer?->biller_id,
                    'user_tenant_id' => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('bills.errors.void_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        // ── BILL VOIDING APPROVAL WORKFLOW ───────────────────────────────
        // If the bill to be voided exceeds the threshold, require admin approval.
        // This prevents unauthorized voiding of large bills.
        $voidingThreshold = (float) config('bills.voiding_approval_threshold', 1000);
        if ($voidingThreshold > 0 && $bill->total_amount > $voidingThreshold) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'bill.voiding_requires_approval',
                'severity'       => 'high',
                'auditable_type' => Bill::class,
                'auditable_id'   => $bill->id,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'bill_id' => $bill->id,
                    'bill_amount' => $bill->total_amount,
                    'threshold' => $voidingThreshold,
                ],
            ]);

            return redirect()->back()
                ->withInput()
                ->withErrors(['reason' => __('bills.errors.voiding_requires_approval', [
                    'amount' => number_format($bill->total_amount, 2),
                ])]);
        }
        // ── END APPROVAL WORKFLOW ───────────────────────────────────────

        if ($bill->status === BillStatus::PAID) {
            return redirect()->back()
                ->with('error', __('bills.messages.cannot_void_paid'));
        }

        if ($bill->status === BillStatus::VOIDED) {
            return redirect()->back()
                ->with('error', __('bills.messages.already_voided'));
        }

        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        DB::transaction(function () use ($bill, $request) {
            // Unlink meter reading if any
            MeterReading::where('bill_id', $bill->id)->update([
                'bill_id' => null,
                'status' => MeterReading::STATUS_PENDING,
            ]);

            $bill->update([
                'status' => BillStatus::VOIDED,
                'voided_at' => now(),
                'voided_by' => $request->user()?->id,
                'void_reason' => $request->input('reason'),
            ]);
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        CacheService::flushBillList();

        $this->auditService->record([
            'user_id' => $request->user()?->id,
            'action' => 'bill.voided',
            'auditable_type' => Bill::class,
            'auditable_id' => $bill->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'reason' => $request->input('reason'),
                'previous_status' => $bill->getOriginal('status') instanceof \BackedEnum ? $bill->getOriginal('status')->value : (string) $bill->getOriginal('status'),
            ],
        ]);

        return redirect()->route('bills.index')
            ->with('status', __('bills.messages.voided'));
    }

    public function destroy(int $id)
    {
        $bill = Bill::with('customer')->findOrFail($id);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to delete this bill.
        // A user can delete a bill if:
        // 1. The bill's customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has delete_bills permission (checked via middleware)
        $currentUser = request()->user();
        $hasAccess = false;

        // Check 1: Tenant ownership (bill's customer belongs to user's biller/tenant)
        if ($currentUser->tenant_id && $bill->customer && $bill->customer->biller_id === $currentUser->tenant_id) {
            $hasAccess = true;
        }

        // Check 2: Role-based permissions (admin/editor can delete any bill in their tenant)
        if (!$hasAccess && $currentUser->can('delete_bills')) {
            if ($currentUser->tenant_id === null || ($bill->customer && $bill->customer->biller_id === $currentUser->tenant_id)) {
                $hasAccess = true;
            }
        }

        if (!$hasAccess) {
            $this->auditService->record([
                'user_id'        => $currentUser->id,
                'action'         => 'bill.delete_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Bill::class,
                'auditable_id'   => $bill->id,
                'ip'             => request()->ip(),
                'user_agent'     => request()->userAgent(),
                'meta'           => [
                    'bill_id' => $bill->id,
                    'customer_id' => $bill->customer_id,
                    'customer_biller_id' => $bill->customer?->biller_id,
                    'user_tenant_id' => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('bills.errors.delete_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        if ($bill->status === BillStatus::PAID) {
            return redirect()->back()
                ->with('error', __('bills.messages.cannot_edit_paid'));
        }

        if ($bill->status === BillStatus::VOIDED) {
            return redirect()->back()
                ->with('error', __('bills.messages.cannot_edit_voided'));
        }

        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        DB::transaction(function () use ($bill) {
            // Unlink meter reading if any
            MeterReading::where('bill_id', $bill->id)->update([
                'bill_id' => null,
                'status' => MeterReading::STATUS_PENDING,
            ]);

            $this->billService->delete($bill);
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        CacheService::flushBillList();

        $this->auditService->record([
            'user_id' => request()->user()?->id,
            'action' => 'bill.deleted',
            'auditable_type' => Bill::class,
            'auditable_id' => $bill->id,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->route('bills.index')->with('status', __('bills.messages.deleted'));
    }
}
