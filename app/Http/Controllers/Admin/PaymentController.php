<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\BillStatus;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\AuditService;
use App\Services\BehavioralAnomalyService;
use App\Services\CacheService;
use App\Services\PaymentQuotaService;
use App\Services\ReceiptService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly ReceiptService $receipts,
        private readonly PaymentQuotaService $paymentQuotaService,
        private readonly BehavioralAnomalyService $anomalyService,
    ) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'bill_id' => ['nullable', 'integer'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string'],
            'channel' => ['nullable', 'string'],
            'paid_at' => ['nullable', 'date'],
        ]);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to create this payment.
        // A user can create a payment if:
        // 1. The customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has create_payments permission (checked via middleware)
        $currentUser = $request->user();
        $customer = Customer::findOrFail($data['customer_id']);
        
        if ($currentUser->tenant_id && $customer->biller_id !== $currentUser->tenant_id) {
            $this->audit->record([
                'user_id'        => $currentUser->id,
                'action'         => 'payment.create_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Payment::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'attempted_customer_id' => $customer->id,
                    'customer_biller_id'    => $customer->biller_id,
                    'user_tenant_id'       => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('payments.errors.create_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        // ── PAYMENT QUOTA CHECK (Business Logic Abuse Prevention) ─────────
        // Verify that the user has not exceeded their daily payment quota.
        // This quota is tied to user_id (identity), not IP or session,
        // preventing bypass via IP rotation or multiple sessions.
        $quotaCheck = $this->paymentQuotaService->checkQuota($currentUser->id, $currentUser->tenant_id, 1);
        if (!$quotaCheck['allowed']) {
            $this->audit->record([
                'user_id'        => $currentUser->id,
                'action'         => 'payment.quota_exceeded',
                'severity'       => 'critical',
                'auditable_type' => Payment::class,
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
                ->withErrors(['amount_paid' => __('payments.errors.quota_exceeded', [
                    'remaining' => $quotaCheck['remaining'],
                    'quota' => $quotaCheck['quota'],
                ])]);
        }
        // ── END QUOTA CHECK ─────────────────────────────────────────────

        // ── BEHAVIORAL ANOMALY DETECTION ───────────────────────────────
        // Check for suspicious behavior patterns (multiple accounts from same IP,
        // high action frequency, distributed attack patterns).
        $anomalyCheck = $this->anomalyService->checkAnomaly($request->ip(), $currentUser->id, 'payment.created');
        if ($anomalyCheck['flagged']) {
            // Log the anomaly (already done by the service)
            // Optionally block the request or require additional verification
            return redirect()->back()
                ->withInput()
                ->withErrors(['amount_paid' => __('security.errors.anomaly_detected', [
                    'reason' => $anomalyCheck['reason'],
                ])]);
        }
        // ── END ANOMALY DETECTION ───────────────────────────────────────

        $payment = null;
        DB::transaction(function () use (&$payment, $data, $request) {
            $payment = Payment::create($data + [
                            ]);

            $this->audit->record([
                'user_id' => $request->user()?->id,
                'action' => 'payment.created',
                'auditable_type' => Payment::class,
                'auditable_id' => $payment->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'amount_paid' => $payment->amount_paid,
                    'status' => $payment->status,
                    'channel' => $payment->channel,
                ],
            ]);
        });

        return redirect()->route('payments.show', $payment)->with('status', 'Payment created');
    }

    public function storeManual(Request $request)
    {
        $data = $request->validate([
            'bill_id' => ['required', 'integer', 'exists:bills,id'],
            'amount_paid' => ['required', 'numeric', 'min:0.01'],
            'channel' => ['required', 'string'],
            'receipt_number' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $bill = \App\Models\Bill::with('customer')->findOrFail($data['bill_id']);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to create this payment.
        // A user can create a payment if:
        // 1. The bill's customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has create_payments permission (checked via middleware)
        $currentUser = $request->user();
        if ($currentUser->tenant_id && $bill->customer && $bill->customer->biller_id !== $currentUser->tenant_id) {
            $this->audit->record([
                'user_id'        => $currentUser->id,
                'action'         => 'payment.create_manual_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Payment::class,
                'auditable_id'   => null,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'attempted_bill_id' => $bill->id,
                    'bill_customer_biller_id' => $bill->customer?->biller_id,
                    'user_tenant_id' => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('payments.errors.create_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        // ── PAYMENT QUOTA CHECK (Business Logic Abuse Prevention) ─────────
        // Verify that the user has not exceeded their daily payment quota.
        // This quota is tied to user_id (identity), not IP or session,
        // preventing bypass via IP rotation or multiple sessions.
        $quotaCheck = $this->paymentQuotaService->checkQuota($currentUser->id, $currentUser->tenant_id, 1);
        if (!$quotaCheck['allowed']) {
            $this->audit->record([
                'user_id'        => $currentUser->id,
                'action'         => 'payment.quota_exceeded',
                'severity'       => 'critical',
                'auditable_type' => Payment::class,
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

            return redirect()->route('bills.index')
                ->with('error', __('payments.errors.quota_exceeded', [
                    'remaining' => $quotaCheck['remaining'],
                    'quota' => $quotaCheck['quota'],
                ]));
        }
        // ── END QUOTA CHECK ─────────────────────────────────────────────

        // ── BEHAVIORAL ANOMALY DETECTION ───────────────────────────────
        // Check for suspicious behavior patterns (multiple accounts from same IP,
        // high action frequency, distributed attack patterns).
        $anomalyCheck = $this->anomalyService->checkAnomaly($request->ip(), $currentUser->id, 'payment.created_manual');
        if ($anomalyCheck['flagged']) {
            // Log the anomaly (already done by the service)
            // Optionally block the request or require additional verification
            return redirect()->route('bills.index')
                ->with('error', __('security.errors.anomaly_detected', [
                    'reason' => $anomalyCheck['reason'],
                ]));
        }
        // ── END ANOMALY DETECTION ───────────────────────────────────────

        if ($bill->status->value === 'paid') {
            return redirect()->route('bills.index')
                ->with('error', __('bills.messages.already_paid'));
        }

        if ($bill->status->value === 'voided') {
            return redirect()->route('bills.index')
                ->with('error', __('bills.messages.cannot_pay_voided'));
        }

        $payment = null;
        DB::transaction(function () use (&$payment, $data, $bill, $request) {
            $payment = Payment::create([
                'biller_id' => $bill->biller_id,
                'bill_id' => $bill->id,
                'customer_id' => $bill->customer_id,
                'amount_paid' => $data['amount_paid'],
                'channel' => $data['channel'],
                'status' => 'success',
                'receipt_number' => $data['receipt_number'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
                'created_by' => $request->user()?->id,
            ]);

            $bill->update(['status' => BillStatus::PAID]);

            // Auto-generate receipt
            try {
                $this->receipts->createForPayment($payment->fresh());
            } catch (\Throwable $e) {
                Log::warning('receipt_generation_failed', ['payment_id' => $payment->id, 'error' => $e->getMessage()]);
            }

            $this->audit->record([
                'user_id' => $request->user()?->id,
                'action' => 'payment.manual',
                'auditable_type' => Payment::class,
                'auditable_id' => $payment->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'bill_id' => $bill->id,
                    'amount_paid' => $payment->amount_paid,
                    'channel' => $payment->channel,
                ],
            ]);
        });

        return redirect()->route('bills.index')
            ->with('status', __('bills.messages.payment_recorded'));
    }

    public function index(Request $request)
    {
        $this->audit->record([
            'user_id' => request()->user()?->id,
            'action' => 'payment.viewed_list',
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $filters = $request->only([
            'q',
            'status',
            'channel',
            'customer_id',
            'bill_id',
            'from',
            'to',
        ]);

                $query = Payment::query()
            ->with('customer', 'bill')
            ->latest();

        $query->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')));
        $query->when($request->filled('channel'), fn ($q) => $q->where('channel', (string) $request->input('channel')));
        $query->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', (int) $request->input('customer_id')));
        $query->when($request->filled('bill_id'), fn ($q) => $q->where('bill_id', (int) $request->input('bill_id')));

        $query->when($request->filled('from'), fn ($q) => $q->whereDate('paid_at', '>=', (string) $request->input('from')));
        $query->when($request->filled('to'), fn ($q) => $q->whereDate('paid_at', '<=', (string) $request->input('to')));

        $payments = $query->get();

        if ($request->filled('q')) {
            $term = strtolower(trim((string) $request->input('q')));
            $payments = $payments->filter(function ($payment) use ($term) {
                return str_contains(strtolower((string) $payment->receipt_number), $term)
                    || str_contains(strtolower((string) $payment->telebirr_txn_id), $term)
                    || str_contains(strtolower((string) $payment->id), $term)
                    || ($payment->customer && (
                        str_contains(strtolower((string) $payment->customer->name), $term)
                        || str_contains(strtolower((string) $payment->customer->reference_code), $term)
                        || str_contains(strtolower((string) $payment->customer->meter_no), $term)
                    ));
            });
        }

        // Get per_page from request or default to 20
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
        $items = $payments->slice(($page - 1) * $perPage, $perPage)->values();
        
        $payments = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $payments->count(),
            $perPage,
            $page,
            ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
        );
        $payments->appends($request->query());

        $customers = Customer::query()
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

        $selectedCustomer = $filters['customer_id'] ?? null;

        return view('admin.payments.index', compact('payments', 'filters', 'customers', 'customersJson', 'selectedCustomer', 'perPage'));
    }

    public function show(int $id)
    {
                $payment = Payment::with('customer', 'bill')
            ->findOrFail($id);

        $this->audit->record([
            'user_id' => request()->user()?->id,
            'action' => 'payment.viewed',
            'auditable_type' => Payment::class,
            'auditable_id' => $payment->id,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => [
                'status' => $payment->status?->value ?? (string) $payment->status,
                'channel' => $payment->channel?->value ?? (string) $payment->channel,
                'amount_paid' => $payment->amount_paid,
            ],
        ]);

        return view('admin.payments.show', compact('payment'));
    }

    public function update(Request $request, int $id)
    {
        $payment = Payment::with('customer')->findOrFail($id);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to update this payment.
        // A user can update a payment if:
        // 1. The payment's customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has edit_payments permission (checked via middleware)
        $currentUser = $request->user();
        $hasAccess = false;

        // Check 1: Tenant ownership (payment's customer belongs to user's biller/tenant)
        if ($currentUser->tenant_id && $payment->customer && $payment->customer->biller_id === $currentUser->tenant_id) {
            $hasAccess = true;
        }

        // Check 2: Role-based permissions (admin/editor can update any payment in their tenant)
        if (!$hasAccess && $currentUser->can('edit_payments')) {
            if ($currentUser->tenant_id === null || ($payment->customer && $payment->customer->biller_id === $currentUser->tenant_id)) {
                $hasAccess = true;
            }
        }

        if (!$hasAccess) {
            $this->audit->record([
                'user_id'        => $currentUser->id,
                'action'         => 'payment.update_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Payment::class,
                'auditable_id'   => $payment->id,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => [
                    'payment_id' => $payment->id,
                    'customer_id' => $payment->customer_id,
                    'customer_biller_id' => $payment->customer?->biller_id,
                    'user_tenant_id' => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('payments.errors.update_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        $old = $payment->getAttributes();

        $data = $request->validate([
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string'],
            'channel' => ['nullable', 'string'],
            'paid_at' => ['nullable', 'date'],
        ]);

        // ── PAYMENT ADJUSTMENT APPROVAL WORKFLOW ───────────────────────────
        // If the payment adjustment exceeds the threshold, require admin approval.
        // This prevents unauthorized manipulation of payment amounts.
        $adjustmentThreshold = (float) config('payments.adjustment_approval_threshold', 1000);
        $requiresApproval = false;

        if (isset($data['amount_paid']) && $data['amount_paid'] !== null) {
            $oldAmount = (float) ($old['amount_paid'] ?? 0);
            $newAmount = (float) $data['amount_paid'];
            $adjustment = abs($newAmount - $oldAmount);

            if ($adjustment > $adjustmentThreshold) {
                $requiresApproval = true;
                $this->audit->record([
                    'user_id'        => $request->user()->id,
                    'action'         => 'payment.adjustment_requires_approval',
                    'severity'       => 'high',
                    'auditable_type' => Payment::class,
                    'auditable_id'   => $payment->id,
                    'ip'             => $request->ip(),
                    'user_agent'     => $request->userAgent(),
                    'meta'           => [
                        'payment_id' => $payment->id,
                        'old_amount' => $oldAmount,
                        'new_amount' => $newAmount,
                        'adjustment' => $adjustment,
                        'threshold' => $adjustmentThreshold,
                    ],
                ]);

                return redirect()->back()
                    ->withInput()
                    ->withErrors(['amount_paid' => __('payments.errors.adjustment_requires_approval', [
                        'amount' => number_format($adjustment, 2),
                    ])]);
            }
        }
        // ── END APPROVAL WORKFLOW ───────────────────────────────────────

        $payment->fill(array_filter($data, fn ($v) => $v !== null));
        
        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        DB::transaction(function () use ($payment) {
            $payment->save();
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'payment.updated',
            'auditable_type' => Payment::class,
            'auditable_id' => $payment->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'old' => $old,
                'new' => $payment->getAttributes(),
            ],
        ]);

        return redirect()->route('payments.show', $payment)->with('status', 'Payment updated');
    }

    public function destroy(int $id)
    {
        $payment = Payment::with('customer')->findOrFail($id);

        // ── PER-RECORD AUTHORIZATION CHECK (BOLA/IDOR FIX) ─────────────────
        // Verify that the current user has permission to delete this payment.
        // A user can delete a payment if:
        // 1. The payment's customer belongs to the user's tenant (biller_id matches user's tenant_id)
        // 2. OR the user has delete_payments permission (checked via middleware)
        $currentUser = request()->user();
        $hasAccess = false;

        // Check 1: Tenant ownership (payment's customer belongs to user's biller/tenant)
        if ($currentUser->tenant_id && $payment->customer && $payment->customer->biller_id === $currentUser->tenant_id) {
            $hasAccess = true;
        }

        // Check 2: Role-based permissions (admin/editor can delete any payment in their tenant)
        if (!$hasAccess && $currentUser->can('delete_payments')) {
            if ($currentUser->tenant_id === null || ($payment->customer && $payment->customer->biller_id === $currentUser->tenant_id)) {
                $hasAccess = true;
            }
        }

        if (!$hasAccess) {
            $this->audit->record([
                'user_id'        => $currentUser->id,
                'action'         => 'payment.delete_unauthorized_attempt',
                'severity'       => 'critical',
                'auditable_type' => Payment::class,
                'auditable_id'   => $payment->id,
                'ip'             => request()->ip(),
                'user_agent'     => request()->userAgent(),
                'meta'           => [
                    'payment_id' => $payment->id,
                    'customer_id' => $payment->customer_id,
                    'customer_biller_id' => $payment->customer?->biller_id,
                    'user_tenant_id' => $currentUser->tenant_id,
                ],
            ]);

            abort(403, __('payments.errors.delete_unauthorized'));
        }
        // ── END AUTHORIZATION CHECK ─────────────────────────────────────

        $snapshot = $payment->getAttributes();
        
        // ── ATOMIC TRANSACTION FOR CONSISTENCY ─────────────────────────────
        DB::transaction(function () use ($payment) {
            $payment->delete();
        });
        // ── END TRANSACTION ─────────────────────────────────────────────────

        $this->audit->record([
            'user_id' => request()->user()?->id,
            'action' => 'payment.deleted',
            'auditable_type' => Payment::class,
            'auditable_id' => $id,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => [
                'old' => $snapshot,
            ],
        ]);

        return redirect()->route('payments.index')->with('status', 'Payment deleted');
    }
}
