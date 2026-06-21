<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ChargeType;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\MiscCharge;
use App\Services\AuditService;
use App\Services\MiscChargeService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MiscChargeController extends Controller
{
    public function __construct(
        private readonly MiscChargeService $chargeService,
        private readonly AuditService      $audit,
    ) {}

    /**
     * List all miscellaneous charges for this biller.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'charge_type', 'customer_id', 'from', 'to']);
        $perPage = in_array((int) $request->input('per_page', 20), [10, 20, 50, 100])
            ? (int) $request->input('per_page', 20) : 20;

        $charges = MiscCharge::with(['customer', 'chargedBy', 'payment'])
            ->where('status', '!=', MiscCharge::STATUS_CANCELLED)
            ->when($request->filled('status'),      fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('charge_type'), fn ($q) => $q->where('charge_type', $request->charge_type))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', (int) $request->customer_id))
            ->when($request->filled('from'),        fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'),          fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $chargeTypes  = ChargeType::cases();
        $customersJson = Customer::where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id'        => $c->id,
                'name'      => $c->name,
                'reference' => $c->reference_code ?? 'N/A',
                'meter'     => $c->meter_no ?? 'N/A',
            ])
            ->toJson();

        return view('admin.misc-charges.index', compact('charges', 'filters', 'perPage', 'chargeTypes', 'customersJson'));
    }

    /**
     * List voided miscellaneous charges.
     */
    public function voided(Request $request): View
    {
        $filters = $request->only(['search', 'charge_type', 'customer_id', 'from', 'to']);
        $perPage = in_array((int) $request->input('per_page', 20), [10, 20, 50, 100])
            ? (int) $request->input('per_page', 20) : 20;

        $charges = MiscCharge::with(['customer', 'chargedBy', 'payment', 'voidedBy'])
            ->where('status', MiscCharge::STATUS_CANCELLED)
            ->latest('voided_at')
            ->when($request->filled('charge_type'), fn ($q) => $q->where('charge_type', $request->charge_type))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', (int) $request->customer_id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->get();

        if ($request->filled('search')) {
            $term = strtolower(trim((string) $request->input('search')));
            $charges = $charges->filter(function ($charge) use ($term) {
                return $charge->customer && str_contains(strtolower((string) $charge->customer->name), $term);
            });
        }

        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
        $items = $charges->slice(($page - 1) * $perPage, $perPage)->values();
        
        $charges = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $charges->count(),
            $perPage,
            $page,
            ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
        );
        $charges->appends($request->query());

        $chargeTypes = ChargeType::cases();
        $customersJson = Customer::where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id'        => $c->id,
                'name'      => $c->name,
                'reference' => $c->reference_code ?? 'N/A',
                'meter'     => $c->meter_no ?? 'N/A',
            ])
            ->toJson();

        return view('admin.misc-charges.voided', compact('charges', 'filters', 'perPage', 'chargeTypes', 'customersJson'));
    }

    /**
     * Show create form for a new charge.
     */
    public function create(): View
    {
        $chargeTypes = ChargeType::cases();
        $customersJson = Customer::where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id'        => $c->id,
                'name'      => $c->name,
                'reference' => $c->reference_code ?? 'N/A',
                'meter'     => $c->meter_no ?? 'N/A',
            ])
            ->toJson();

        return view('admin.misc-charges.create', compact('chargeTypes', 'customersJson'));
    }

    /**
     * Show a single charge.
     */
    public function show(int $id): View
    {
        $charge = MiscCharge::with(['customer', 'chargedBy', 'payment'])->findOrFail($id);

        return view('admin.misc-charges.show', compact('charge'));
    }

    /**
     * Store a new miscellaneous charge (called from customer show page modal).
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'charge_type' => 'required|string|in:' . implode(',', array_column(ChargeType::cases(), 'value')),
            'description' => 'nullable|string|max:255',
            'amount'      => 'required|numeric|min:0.01|max:999999.99',
        ]);

        // Verify customer exists in this tenant (search_path already scopes the query)
        $customer = Customer::findOrFail($data['customer_id']);

        $charge = $this->chargeService->create(
            $data,
            $request->user()->id,
        );

        $this->audit->record([
            'user_id'        => $request->user()->id,
            'biller_id'      => Tenant::id(),
            'action'         => 'misc_charge.created',
            'auditable_type' => MiscCharge::class,
            'auditable_id'   => $charge->id,
            'ip'             => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'meta'           => [
                'charge_code' => $charge->charge_code,
                'charge_type' => $charge->charge_type?->value,
                'amount'      => $charge->amount,
                'customer_id' => $charge->customer_id,
            ],
        ]);

        // Redirect back to the customer page if that's where the request came from
        $redirect = $request->input('redirect_to_customer')
            ? redirect()->route('customers.show', $customer)
            : redirect()->route('misc-charges.index');

        return $redirect->with('status', __('misc_charges.messages.created', [
            'code' => $charge->charge_code,
        ]));
    }

    /**
     * Show edit form for a pending charge.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $charge = MiscCharge::with('customer')->findOrFail($id);

        if (! $charge->isPending()) {
            return redirect()->route('misc-charges.show', $charge)
                ->with('error', __('misc_charges.errors.only_pending_editable'));
        }

        $chargeTypes = ChargeType::cases();
        return view('admin.misc-charges.edit', compact('charge', 'chargeTypes'));
    }

    /**
     * Update a pending charge.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $charge = MiscCharge::findOrFail($id);

        if (! $charge->isPending()) {
            return redirect()->route('misc-charges.show', $charge)
                ->with('error', __('misc_charges.errors.only_pending_editable'));
        }

        $data = $request->validate([
            'charge_type' => 'required|string|in:' . implode(',', array_column(ChargeType::cases(), 'value')),
            'description' => 'nullable|string|max:255',
            'amount'      => 'required|numeric|min:0.01|max:999999.99',
        ]);

        $charge->update($data);

        $this->audit->record([
            'user_id'        => $request->user()->id,
            'biller_id'      => Tenant::id(),
            'action'         => 'misc_charge.updated',
            'auditable_type' => MiscCharge::class,
            'auditable_id'   => $charge->id,
            'ip'             => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'meta'           => [
                'charge_type' => $charge->charge_type?->value,
                'amount'      => $charge->amount,
            ],
        ]);

        return redirect()->route('misc-charges.show', $charge)
            ->with('status', __('misc_charges.messages.updated'));
    }

    /**
     * Void a pending charge.
     */
    public function void(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $charge = MiscCharge::findOrFail($id);

        if ($charge->status === MiscCharge::STATUS_PAID) {
            return redirect()->back()
                ->with('error', __('misc_charges.errors.cannot_void_paid'));
        }

        if ($charge->status === MiscCharge::STATUS_CANCELLED) {
            return redirect()->back()
                ->with('error', __('misc_charges.errors.already_voided'));
        }

        try {
            $this->chargeService->cancel($charge, $request->input('reason'), $request->user()->id);

            $this->audit->record([
                'user_id'        => $request->user()->id,
                'biller_id'      => Tenant::id(),
                'action'         => 'misc_charge.voided',
                'auditable_type' => MiscCharge::class,
                'auditable_id'   => $charge->id,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => ['reason' => $request->input('reason')],
            ]);

            return back()->with('status', __('misc_charges.messages.voided'));

        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Initiate Telebirr payment for a charge.
     */
    public function initiatePayment(Request $request, int $id): RedirectResponse
    {
        $charge = MiscCharge::findOrFail($id);

        if (! $charge->isPending()) {
            return back()->with('error', __('misc_charges.errors.not_pending'));
        }

        try {
            $result = $this->chargeService->initiatePayment($charge, $request->user()->id);

            $this->audit->record([
                'user_id'        => $request->user()->id,
                'biller_id'      => Tenant::id(),
                'action'         => 'misc_charge.payment_initiated',
                'auditable_type' => MiscCharge::class,
                'auditable_id'   => $charge->id,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'meta'           => ['payment_id' => $result['payment']->id],
            ]);

            return redirect()->route('misc-charges.show', $charge)
                ->with('status', __('misc_charges.messages.payment_initiated'))
                ->with('telebirr_raw_request', $result['raw_request']);

        } catch (\Throwable $e) {
            return back()->with('error', __('misc_charges.errors.payment_failed', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Cancel a pending charge.
     */
    public function cancel(Request $request, int $id): RedirectResponse
    {
        $charge = MiscCharge::findOrFail($id);

        try {
            $this->chargeService->cancel($charge, null, $request->user()->id);

            $this->audit->record([
                'user_id'        => $request->user()->id,
                'biller_id'      => Tenant::id(),
                'action'         => 'misc_charge.cancelled',
                'auditable_type' => MiscCharge::class,
                'auditable_id'   => $charge->id,
                'ip'             => $request->ip(),
                'user_agent'     => $request->userAgent(),
            ]);

            return back()->with('status', __('misc_charges.messages.cancelled'));

        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
