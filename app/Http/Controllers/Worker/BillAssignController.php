<?php

namespace App\Http\Controllers\Worker;

use App\Enums\BillStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Worker\ApplyBillPenaltyRequest;
use App\Models\Bill;
use App\Services\AuditService;
use App\Services\BillService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillAssignController extends Controller
{
    public function __construct(
        private readonly BillService $billService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: null;
        $month = $request->string('month')->toString() ?: null;
        $customer = $request->string('customer')->toString() ?: null;

        $userId = $request->user()->id;

        // Pagination
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 20;
        }

        $bills = Bill::with(['customer', 'biller'])
            ->where('biller_id', $request->user()->biller_id)
            ->where(function ($q) use ($userId) {
                // Bills issued by this worker OR bills generated from readings recorded by this worker
                $q->where('issued_by', $userId)
                  ->orWhereHas('meterReading', fn ($mq) => $mq->where('read_by', $userId));
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($month, fn ($q) => $q->whereDate('billing_month', $month))
            ->latest()
            ->get();

        if ($customer) {
            $term = strtolower(trim((string) $customer));
            $bills = $bills->filter(function ($bill) use ($term) {
                return ((string) $bill->customer_id === $term) ||
                       ($bill->customer && str_contains(strtolower((string) $bill->customer->name), $term));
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

        return view('worker.bills.index', compact('bills', 'status', 'month', 'customer', 'perPage'));
    }

    public function show(Request $request, Bill $bill): View
    {
        $userId = $request->user()->id;

        // Load the meter reading relationship
        $bill->load('meterReading');

        // Check if worker has access to this bill (either issued by them or from their meter reading)
        $hasAccess = false;
        
        // Check if worker issued this bill
        if ($bill->issued_by == $userId) {
            $hasAccess = true;
        }
        
        // Check if bill was generated from a meter reading by this worker
        if ($bill->meterReading && $bill->meterReading->read_by == $userId) {
            $hasAccess = true;
        }

        if (!$hasAccess) {
            abort(403, 'You do not have permission to view this bill.');
        }

        $bill->load(['customer', 'biller', 'payments']);

        return view('worker.bills.show', compact('bill'));
    }

    public function applyPenalty(ApplyBillPenaltyRequest $request, Bill $bill)
    {
        // TODO: BillService apply penalty
        $data = $request->validated();

        $previousPenalty = (float) ($bill->penalty_amount ?? 0);

        if ((int) $bill->issued_by !== (int) $request->user()->id) {
            abort(403);
        }

        if (($bill->status?->value ?? (string) $bill->status) === BillStatus::PAID->value) {
            return back()->withErrors(['penalty_amount' => 'Cannot apply penalty to a paid bill.']);
        }

        $this->billService->applyPenalty($bill, (float) $data['penalty_amount']);

        $this->audit->record([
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

        return back()->with('status', 'penalty applied');
    }
}
