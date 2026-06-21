@extends('layouts.app')

@section('title', __('misc_charges.title'))
@section('page-title', __('misc_charges.title'))



@section('actions')
    <a href="{{ route('misc-charges.create') }}" class="btn btn-primary">
        <span class="d-none d-sm-inline">{{ __('misc_charges.actions.add') }}</span>
        <i class="bi bi-plus-lg d-sm-none"></i>
    </a>
    <a href="{{ route('misc-charges.voided') }}" class="btn btn-outline-danger" title="{{ __('misc_charges.stats.voided_charges') }}">
        <span class="d-none d-sm-inline">{{ __('misc_charges.stats.voided_charges') }}</span>
        <i class="bi bi-file-earmark-x d-sm-none"></i>
    </a>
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
    .al-filter-group input[type="date"]::-webkit-calendar-picker-indicator { filter:invert(0.5); cursor:pointer; }
    .al-apply-btn { background:#0f4c81; color:#fff; border:none; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; cursor:pointer; transition:background 0.15s; white-space:nowrap; }
    .al-apply-btn:hover { background:#0d3d6b; }
    .al-reset-btn { background:#fff; color:#64748b; border:1px solid #e2e8f0; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; text-decoration:none; }
    .al-reset-btn:hover { border-color:#0f4c81; color:#0f4c81; }
    .al-table { width:100%; border-collapse:collapse; }
    .al-table thead tr { background:#f8fafc; }
    .al-table thead th { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; padding:0.65rem 1rem; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
    .al-table tbody td { padding:0.65rem 1rem; font-size:0.875rem; border-bottom:1px solid #f1f5f9; color:#374151; }
    .al-table tbody tr:last-child td { border-bottom:none; }
    .al-table tbody tr:hover td { background:#fafbff; }
    .mc-badge { display:inline-flex; align-items:center; gap:0.25rem; padding:0.2rem 0.6rem; border-radius:4px; font-size:0.75rem; font-weight:600; }
    .mc-badge-paid { background:#f0fdf4; color:#15803d; }
    .mc-badge-pending { background:#fffbeb; color:#d97706; }
    .mc-badge-cancelled { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    @media (max-width:768px) {
        .al-filter-bar { gap:0.5rem; }
        .al-filter-group { width:calc(50% - 0.25rem); }
        .al-filter-group .form-control,
        .al-filter-group .form-select { width:100%; }
        .al-table tbody td { padding:0.5rem 0.75rem; font-size:0.85rem; }
        th:nth-child(2), td:nth-child(2), th:nth-child(4), td:nth-child(4), th:nth-child(5), td:nth-child(5), th:nth-child(6), td:nth-child(6), th:nth-child(8), td:nth-child(8) { display:none; }
    }
    @media (max-width:576px) {
        .al-filter-group { width:100%; }
        .al-table tbody td { padding:0.5rem 0.5rem; font-size:0.8rem; }
    }
    .al-card .dropdown .dropdown-menu { z-index: 1050; }
    .mc-action-btn {
        background: none; border: none; width: 32px; height: 32px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.9rem; cursor: pointer; transition: all 0.15s ease; color: #64748b;
        text-decoration: none;
    }
    .mc-action-btn:hover { background: #f1f5f9; color: #0f172a; }
    .mc-action-btn.view:hover { background: #dbeafe; color: #1d4ed8; }
    .mc-action-btn.user:hover { background: #dcfce7; color: #166534; }
    .mc-action-btn.edit:hover { background: #fef9c3; color: #a16207; }
    .mc-action-btn.del:hover { background: #fee2e2; color: #dc2626; }
    .mc-index-footer {
        padding: 0.75rem 1.5rem;
        border-top: 1px solid #f1f5f9;
        background: #f8fafc;
        border-radius: 0 0 10px 10px;
    }
    @media (min-width:992px) {
        .filter-collapse-mobile { display: block !important; }
    }
</style>

<div style="display:flex; justify-content:flex-start; padding:0.5rem 0;">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapseMisc">
        <i class="bi bi-funnel me-1"></i>{{ __('misc_charges.filters.filter') }}
    </button>
</div>

<form method="GET" action="{{ route('misc-charges.index') }}" id="perPageForm">
    @foreach($filters as $key => $value)
        @if($value && !in_array($key, ['_token', '_method', 'page', 'per_page']))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <div class="al-card">
        <div class="al-card-header">
            <span class="al-card-title"><i class="bi bi-receipt me-1"></i>{{ __('misc_charges.title') }}</span>
        </div>
        <div class="collapse filter-collapse-mobile {{ !empty(array_filter($filters)) ? 'show' : '' }}" id="filterCollapseMisc">
            <div class="al-filter-bar">
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('misc_charges.filters.status') }}</span>
                    <select name="status" class="form-select">
                        <option value="">{{ __('misc_charges.filters.all_statuses') }}</option>
                        <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>{{ __('misc_charges.status.pending') }}</option>
                        <option value="paid" @selected(($filters['status'] ?? '') === 'paid')>{{ __('misc_charges.status.paid') }}</option>
                        <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>{{ __('misc_charges.status.cancelled') }}</option>
                    </select>
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('misc_charges.filters.type') }}</span>
                    <select name="charge_type" class="form-select">
                        <option value="">{{ __('misc_charges.filters.all_types') }}</option>
                        @foreach($chargeTypes as $type)
                            <option value="{{ $type->value }}" @selected(($filters['charge_type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('misc_charges.filters.from') }}</span>
                    <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('misc_charges.filters.to') }}</span>
                    <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
                </div>
                <div style="padding-top:1.1rem;display:flex;gap:0.4rem;">
                    <button type="submit" class="al-apply-btn">{{ __('app.actions.filter') }}</button>
                    <a href="{{ route('misc-charges.index') }}" class="al-reset-btn">{{ __('app.actions.reset') }}</a>
                </div>
            </div>
        </div>

        <div class="table-responsive">
        <table class="al-table">
            <thead>
                <tr>
                    <th style="width:40px;">{{ __('misc_charges.table.number') }}</th>
                    <th>{{ __('misc_charges.table.code') }}</th>
                    <th>{{ __('misc_charges.table.customer') }}</th>
                    <th>{{ __('misc_charges.table.type') }}</th>
                    <th class="d-none d-md-table-cell">{{ __('misc_charges.table.description') }}</th>
                    <th>{{ __('misc_charges.table.amount') }}</th>
                    <th>{{ __('misc_charges.table.status') }}</th>
                    <th class="d-none d-md-table-cell">{{ __('misc_charges.table.date') }}</th>
                    <th class="text-center" style="width:1%;">{{ __('customers.table.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($charges as $charge)
                <tr data-href="{{ route('misc-charges.show', $charge) }}" style="cursor:pointer;">
                    <td class="text-muted">{{ ($charges->currentPage() - 1) * $charges->perPage() + $loop->iteration }}</td>
                    <td style="font-family:monospace;font-size:0.8rem;color:#64748b;">{{ $charge->charge_code }}</td>
                    <td>
                        <div style="font-weight:600;font-size:0.875rem;">{{ $charge->customer->name }}</div>
                    </td>
                    <td><span class="mc-badge" style="background:#f8fafc;color:#64748b;border:1px solid #e2e8f0;">{{ $charge->charge_type?->label() }}</span></td>
                    <td class="d-none d-md-table-cell" style="color:#94a3b8;font-size:0.82rem;">{{ $charge->description ?? '—' }}</td>
                    <td style="font-weight:600;">{{ number_format($charge->amount, 2) }}</td>
                    <td>
                        @if($charge->status === 'paid')
                            <span class="mc-badge mc-badge-paid">{{ __('misc_charges.status.paid') }}</span>
                        @elseif($charge->status === 'cancelled')
                            <span class="mc-badge mc-badge-cancelled">{{ __('misc_charges.status.cancelled') }}</span>
                        @else
                            <span class="mc-badge mc-badge-pending">{{ __('misc_charges.status.pending') }}</span>
                        @endif
                    </td>
                    <td class="d-none d-md-table-cell" style="color:#94a3b8;font-size:0.82rem;">{{ $charge->created_at->format('Y-m-d') }}</td>
                    <td class="text-center" style="white-space:nowrap;" onclick="event.stopPropagation()">
                        <!-- Desktop: Inline buttons -->
                        <div class="d-none d-md-inline">
                            <a href="{{ route('misc-charges.show', $charge) }}" class="mc-action-btn view" title="{{ __('app.actions.view') }}">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('customers.show', $charge->customer) }}" class="mc-action-btn user" title="{{ __('misc_charges.actions.view_customer') }}">
                                <i class="bi bi-person"></i>
                            </a>
                            @if($charge->isPending())
                            <a href="{{ route('misc-charges.edit', $charge) }}" class="mc-action-btn edit" title="{{ __('app.actions.edit') }}">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button type="button" class="mc-action-btn del" data-bs-toggle="modal" data-bs-target="#voidModal{{ $charge->id }}" title="{{ __('misc_charges.actions.void') }}">
                                <i class="bi bi-slash-circle"></i>
                            </button>
                            @endif
                        </div>
                        <!-- Mobile: Dropdown -->
                        <div class="dropdown d-md-none">
                            <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('misc-charges.show', $charge) }}"><i class="bi bi-eye me-2"></i>{{ __('app.actions.view') }}</a></li>
                                <li><a class="dropdown-item" href="{{ route('customers.show', $charge->customer) }}"><i class="bi bi-person me-2"></i>{{ __('misc_charges.actions.view_customer') }}</a></li>
                                @if($charge->isPending())
                                <li><a class="dropdown-item" href="{{ route('misc-charges.edit', $charge) }}"><i class="bi bi-pencil me-2"></i>{{ __('app.actions.edit') }}</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#voidModal{{ $charge->id }}">
                                        <i class="bi bi-slash-circle me-2"></i>{{ __('misc_charges.actions.void') }}
                                    </button>
                                </li>
                                @endif
                            </ul>
                        </div>
                    </td>
                </tr>

                @empty
                <tr><td colspan="9" style="text-align:center;padding:2rem;color:#94a3b8;">{{ __('misc_charges.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mc-index-footer">{{ $charges->links('vendor.pagination.bootstrap-5-custom', ['perPage' => $perPage]) }}</div>
    </div>
</form>

{{-- Void Confirmation Modals - Outside the filter form to avoid nested forms --}}
@foreach($charges as $charge)
@if($charge->isPending())
<div class="modal fade" id="voidModal{{ $charge->id }}" tabindex="-1" aria-labelledby="voidModalLabel{{ $charge->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="voidModalLabel{{ $charge->id }}">{{ __('misc_charges.actions.void') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('misc-charges.void', $charge) }}">
                @csrf
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px;"></i>
                    </div>
                    <p class="mb-1 fw-semibold text-danger">{{ __('misc_charges.actions.void_confirm') }}</p>
                    <p class="text-muted small mb-0">
                        <strong>{{ $charge->customer->name }}</strong> - {{ $charge->charge_code }}
                    </p>
                    <div class="mt-3">
                        <label for="voidReason{{ $charge->id }}" class="form-label small fw-semibold">{{ __('bills.modal.void_reason_label') }}</label>
                        <textarea name="reason" id="voidReason{{ $charge->id }}" class="form-control" rows="3" placeholder="{{ __('bills.modal.void_reason_placeholder') }}" required minlength="5"></textarea>
                        <div class="form-text text-danger small">{{ __('bills.modal.void_warning') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('bills.modal.cancel') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('misc_charges.actions.void') }}</button>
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
