@extends('layouts.app')

@section('title', __('bills.title'))
@section('page-title', __('bills.title'))

@section('actions')
    <a href="{{ route('bills.voided') }}" class="btn btn-outline-danger" title="{{ __('bills.stats.voided_bills') }}">
        <span class="d-none d-sm-inline">{{ __('bills.stats.voided_bills') }}</span>
        <i class="bi bi-file-earmark-x d-sm-none"></i>
    </a>
@endsection

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('app.nav.bills') }}</span>
</div>
@endsection

@section('content')
<style>
    .al-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; margin-bottom:1.25rem; }
    .al-card-header { display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1.25rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:0.5rem; }
    .al-card-title { font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b; }
    .al-filter-bar { display:flex; align-items:flex-end; gap:0.75rem; padding:0.85rem 1.25rem; background:#f8fafc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; }
    .al-filter-group { display:flex; flex-direction:column; gap:0.2rem; }
    .al-filter-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .al-filter-group .form-control,
    .al-filter-group .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.85rem; padding:0.4rem 0.7rem; background:#fff; color:#374151; transition:border-color 0.15s, box-shadow 0.15s; }
    .al-filter-group .form-control:focus,
    .al-filter-group .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none !important; }
    .al-filter-group .form-control::placeholder { color:#cbd5e1; }
    .al-filter-group .form-control:active,
    .al-filter-group .form-select:active { outline:none !important; box-shadow:none !important; border-color:#cbd5e1; }
    .al-filter-group input[type="month"]::-webkit-calendar-picker-indicator { filter:invert(0.5); cursor:pointer; }
    .al-apply-btn { background:#0f4c81; color:#fff; border:none; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; cursor:pointer; transition:background 0.15s; white-space:nowrap; text-decoration:none; display:inline-flex;align-items:center; }
    .al-apply-btn:hover { background:#0d3d6b; }
    .al-reset-btn { background:#fff; color:#64748b; border:1px solid #e2e8f0; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; text-decoration:none; display:inline-flex;align-items:center; }
    .al-reset-btn:hover { border-color:#0f4c81; color:#0f4c81; }
    .al-table { width:100%; border-collapse:collapse; }
    .al-table thead tr { background:#f8fafc; }
    .al-table thead th { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; padding:0.65rem 1rem; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
    .al-table tbody td { padding:0.65rem 1rem; font-size:0.875rem; border-bottom:1px solid #f1f5f9; color:#374151; }
    .al-table tbody tr:last-child td { border-bottom:none; }
    .al-table tbody tr:hover td { background:#fafbff; }
    .bl-badge { display:inline-flex; align-items:center; gap:0.25rem; padding:0.2rem 0.6rem; border-radius:4px; font-size:0.75rem; font-weight:600; }
    .bl-badge-paid { background:#f0fdf4; color:#15803d; }
    .bl-badge-pending { background:#fffbeb; color:#d97706; }
    .bl-badge-overdue { background:#fee2e2; color:#b91c1c; }
    .bl-badge-cancelled { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .bl-badge-voided { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .al-index-footer { padding: 0.75rem 1.5rem; border-top: 1px solid #f1f5f9; background: #f8fafc; border-radius: 0 0 10px 10px; }
    .bl-action-btn {
        background: none; border: none; width: 32px; height: 32px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.9rem; cursor: pointer; transition: all 0.15s ease; color: #64748b;
    }
    .bl-action-btn:hover { background: #f1f5f9; color: #0f172a; }
    .bl-action-btn.view:hover { background: #dbeafe; color: #1d4ed8; }
    .bl-action-btn.edit:hover { background: #fef9c3; color: #a16207; }
    .bl-action-btn.del:hover { background: #fee2e2; color: #dc2626; }
    .bl-action-btn.pay:hover { background: #dcfce7; color: #15803d; }
    .bl-action-btn.receipt:hover { background: #f0fdf4; color: #15803d; }
    @media (max-width:768px) {
        .al-filter-bar { gap:0.5rem; }
        .al-filter-group { width:calc(50% - 0.25rem); }
        .al-filter-group .form-control,
        .al-filter-group .form-select { width:100%; }
        .al-table tbody td { padding:0.5rem 0.75rem; font-size:0.85rem; }
        th:nth-child(3), td:nth-child(3), th:nth-child(6), td:nth-child(6) { display:none; }
    }
    @media (max-width:576px) {
        .al-filter-group { width:100%; }
        .al-table tbody td { padding:0.5rem 0.5rem; font-size:0.8rem; }
    }
    @media (min-width:992px) {
        .filter-collapse-mobile { display: block !important; }
    }
</style>

<div style="display:flex; justify-content:flex-start; padding:0.5rem 0;">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapseBills">
        <i class="bi bi-funnel me-1"></i>{{ __('bills.filters.filter') }}
    </button>
</div>

<form method="GET" action="{{ route('bills.index') }}" id="perPageForm">
    @foreach($filters as $key => $value)
        @if($value && !in_array($key, ['_token', '_method', 'page', 'per_page']))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <div class="al-card">
        <div class="al-card-header">
            <span class="al-card-title"><i class="bi bi-file-earmark-text me-1"></i>{{ __('bills.title') }}</span>
        </div>
        <div class="collapse filter-collapse-mobile {{ !empty(array_filter($filters)) ? 'show' : '' }}" id="filterCollapseBills">
            <div class="al-filter-bar">
            <div class="al-filter-group" style="flex:1;min-width:200px;">
                <span class="al-filter-label">{{ __('bills.search.customer') }}</span>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="{{ __('bills.search.placeholder') }}">
            </div>
            <div class="al-filter-group">
                <span class="al-filter-label">{{ __('bills.filters.status') }}</span>
                <select name="status" class="form-select">
                    <option value="">{{ __('bills.filters.all') }}</option>
                    @foreach(['pending', 'paid', 'overdue', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('bills.status.' . $status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="al-filter-group">
                <span class="al-filter-label">{{ __('bills.filters.month') }}</span>
                <input type="month" name="month" value="{{ $filters['month'] ?? '' }}" class="form-control">
            </div>
            <div style="padding-top:1.1rem;display:flex;gap:0.4rem;">
                <button type="submit" class="al-apply-btn">{{ __('bills.filters.filter') }}</button>
                <a href="{{ route('bills.index') }}" class="al-reset-btn">{{ __('bills.filters.clear') }}</a>
            </div>
        </div>
    </div>

        <div class="table-responsive">
        <table class="al-table">
            <thead>
                <tr>
                    <th style="width:1%;">{{ __('bills.table.number') }}</th>
                    <th>{{ __('bills.table.customer') }}</th>
                    <th>{{ __('bills.table.month') }}</th>
                    <th>{{ __('bills.table.total') }}</th>
                    <th>{{ __('bills.table.status') }}</th>
                    <th>{{ __('bills.table.due') }}</th>
                    <th class="text-center" style="width:1%;">{{ __('customers.table.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bills as $bill)
                <tr data-href="{{ route('bills.show', $bill) }}" style="cursor:pointer;">
                    <td style="color:#94a3b8;font-size:0.82rem;">{{ $bills->firstItem() + $loop->index }}</td>
                    <td>
                        <div style="font-weight:600;font-size:0.875rem;">{{ $bill->customer->name ?? '' }}</div>
                    </td>
                    <td style="color:#94a3b8;font-size:0.82rem;">{{ optional($bill->billing_month)->format('Y-m') }}</td>
                    <td style="font-weight:600;">{{ number_format($bill->total_amount, 2) }}</td>
                    <td>
                        @if($bill->status->value === 'paid')
                            <span class="bl-badge bl-badge-paid">{{ __('bills.status.' . $bill->status->value) }}</span>
                        @elseif($bill->status->value === 'overdue')
                            <span class="bl-badge bl-badge-overdue">{{ __('bills.status.' . $bill->status->value) }}</span>
                        @elseif($bill->status->value === 'cancelled')
                            <span class="bl-badge bl-badge-cancelled">{{ __('bills.status.' . $bill->status->value) }}</span>
                        @elseif($bill->status->value === 'voided')
                            <span class="bl-badge bl-badge-voided">{{ __('bills.status.' . $bill->status->value) }}</span>
                        @else
                            <span class="bl-badge bl-badge-pending">{{ __('bills.status.' . $bill->status->value) }}</span>
                        @endif
                    </td>
                    <td style="color:#94a3b8;font-size:0.82rem;">{{ optional($bill->due_date)->toDateString() }}</td>
                    <td class="text-center" style="white-space:nowrap;" onclick="event.stopPropagation()">
                        <!-- Desktop: Inline buttons -->
                        <div class="d-none d-md-inline">
                            <a href="{{ route('bills.show', $bill) }}" class="bl-action-btn view" title="{{ __('bills.actions.view') }}">
                                <i class="bi bi-eye"></i>
                            </a>
                            @if($bill->status->value === 'paid' && $bill->payments->isNotEmpty())
                                <a href="{{ route('payments.show', $bill->payments->first()) }}" class="bl-action-btn receipt" title="{{ __('bills.actions.view_payment') }}">
                                    <i class="bi bi-receipt"></i>
                                </a>
                            @elseif(!in_array($bill->status->value, ['paid', 'voided', 'cancelled']))
                                <button type="button" class="bl-action-btn pay" data-bs-toggle="modal" data-bs-target="#payModal{{ $bill->id }}" title="{{ __('bills.actions.pay') }}">
                                    <i class="bi bi-cash-coin"></i>
                                </button>
                            @endif
                            @if(!in_array($bill->status->value, ['paid', 'voided']))
                            <a href="{{ route('bills.edit', $bill) }}" class="bl-action-btn edit" title="{{ __('bills.actions.edit') }}">
                                <i class="bi bi-pencil"></i>
                            </a>
                            @endif
                            @if(!in_array($bill->status->value, ['paid', 'voided', 'cancelled']))
                            <button type="button" class="bl-action-btn del" data-bs-toggle="modal" data-bs-target="#voidModal{{ $bill->id }}" title="{{ __('bills.actions.void') }}">
                                <i class="bi bi-x-circle"></i>
                            </button>
                            @endif
                        </div>
                        <!-- Mobile: Dropdown -->
                        <div class="dropdown d-md-none">
                            <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('bills.show', $bill) }}"><i class="bi bi-eye me-2"></i>{{ __('bills.actions.view') }}</a></li>
                                @if($bill->status->value === 'paid' && $bill->payments->isNotEmpty())
                                    <li><a class="dropdown-item" href="{{ route('payments.show', $bill->payments->first()) }}"><i class="bi bi-receipt me-2"></i>{{ __('bills.actions.view_payment') }}</a></li>
                                @elseif(!in_array($bill->status->value, ['paid', 'voided', 'cancelled']))
                                    <li><button type="button" class="dropdown-item text-success" data-bs-toggle="modal" data-bs-target="#payModal{{ $bill->id }}"><i class="bi bi-cash-coin me-2"></i>{{ __('bills.actions.pay') }}</button></li>
                                @endif
                                @if(!in_array($bill->status->value, ['paid', 'voided']))
                                <li><a class="dropdown-item" href="{{ route('bills.edit', $bill) }}"><i class="bi bi-pencil me-2"></i>{{ __('bills.actions.edit') }}</a></li>
                                @endif
                                @if(!in_array($bill->status->value, ['paid', 'voided', 'cancelled']))
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#voidModal{{ $bill->id }}">
                                        <i class="bi bi-x-circle me-2"></i>{{ __('bills.actions.void') }}
                                    </button>
                                </li>
                                @endif
                            </ul>
                        </div>
                    </td>
                </tr>

                @empty
                <tr><td colspan="7" style="text-align:center;padding:2rem;color:#94a3b8;">{{ __('bills.search.no_results') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="al-index-footer">
        {{ $bills->links('vendor.pagination.bootstrap-5-custom', ['perPage' => $perPage]) }}
    </div>
    </div>
</form>

{{-- Void and Pay Modals - Outside the filter form to avoid nested forms --}}
@foreach($bills as $bill)
@if(!in_array($bill->status->value, ['paid', 'voided', 'cancelled']))
<!-- Void Modal -->
<div class="modal fade" id="voidModal{{ $bill->id }}" tabindex="-1" aria-labelledby="voidModalLabel{{ $bill->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="voidModalLabel{{ $bill->id }}">{{ __('bills.modal.void_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('bills.void', $bill) }}">
                @csrf
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="text-danger" viewBox="0 0 16 16">
                            <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                        </svg>
                    </div>
                    <p class="mb-1 fw-semibold text-danger">{{ __('bills.modal.void_confirm') }}</p>
                    <p class="text-muted small mb-0">
                        <strong>{{ $bill->customer->name ?? '' }}</strong> - {{ optional($bill->billing_month)->format('Y-m') }}
                    </p>
                    <div class="mt-3">
                        <label for="voidReason{{ $bill->id }}" class="form-label small fw-semibold">{{ __('bills.modal.void_reason_label') }}</label>
                        <textarea name="reason" id="voidReason{{ $bill->id }}" class="form-control" rows="3" placeholder="{{ __('bills.modal.void_reason_placeholder') }}" required minlength="5"></textarea>
                        <div class="form-text text-danger small">{{ __('bills.modal.void_warning') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('bills.modal.cancel') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('bills.actions.void') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Pay Modal -->
<div class="modal fade" id="payModal{{ $bill->id }}" tabindex="-1" aria-labelledby="payModalLabel{{ $bill->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="payModalLabel{{ $bill->id }}">{{ __('bills.modal.pay_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('payments.storeManual') }}">
                @csrf
                <input type="hidden" name="bill_id" value="{{ $bill->id }}">
                <div class="modal-body">
                    <p class="mb-3 text-muted small">
                        <strong>{{ $bill->customer->name ?? '' }}</strong> - {{ optional($bill->billing_month)->format('Y-m') }}
                    </p>
                    <div class="mb-3">
                        <label for="payAmount{{ $bill->id }}" class="form-label small fw-semibold">{{ __('bills.modal.pay_amount') }}</label>
                        <input type="number" step="0.01" name="amount_paid" id="payAmount{{ $bill->id }}" class="form-control" value="{{ number_format($bill->total_amount, 2, '.', '') }}" required min="0.01">
                    </div>
                    <div class="mb-3">
                        <label for="payChannel{{ $bill->id }}" class="form-label small fw-semibold">{{ __('bills.modal.pay_channel') }}</label>
                        <select name="channel" id="payChannel{{ $bill->id }}" class="form-select" required>
                            <option value="cash">{{ __('bills.channels.cash') }}</option>
                            <option value="telebirr">{{ __('bills.channels.telebirr') }}</option>
                            <option value="ussd">{{ __('bills.channels.ussd') }}</option>
                            <option value="sms">{{ __('bills.channels.sms') }}</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="payReceipt{{ $bill->id }}" class="form-label small fw-semibold">{{ __('bills.modal.pay_receipt') }}</label>
                        <input type="text" name="receipt_number" id="payReceipt{{ $bill->id }}" class="form-control" placeholder="{{ __('bills.modal.pay_receipt_placeholder') }}">
                    </div>
                    <div class="mb-3">
                        <label for="payDate{{ $bill->id }}" class="form-label small fw-semibold">{{ __('bills.modal.pay_date') }}</label>
                        <input type="date" name="paid_at" id="payDate{{ $bill->id }}" class="form-control" value="{{ now()->toDateString() }}">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('bills.modal.cancel') }}</button>
                    <button type="submit" class="btn btn-success">{{ __('bills.actions.pay') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endforeach

<script>
document.querySelectorAll('.al-table tbody tr[data-href]').forEach(tr => {
    tr.addEventListener('click', e => {
        if(e.target.closest('.dropdown') || e.target.closest('button') || e.target.closest('a')) return;
        window.location = tr.dataset.href;
    });
});
</script>
@endsection
