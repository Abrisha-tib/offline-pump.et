@extends('layouts.app')

@section('title', __('bills.stats.voided_bills'))
@section('page-title', __('bills.stats.voided_bills'))

@section('actions')
    <a href="{{ route('bills.index') }}" class="btn btn-outline-secondary" title="{{ __('bills.title') }}">
        <span class="d-none d-sm-inline">{{ __('bills.title') }}</span>
        <span class="d-sm-none">{{ __('app.actions.back') }}</span>
    </a>
@endsection

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('bills.index') }}">{{ __('app.nav.bills') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('bills.stats.voided_bills') }}</span>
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
    .bl-badge-voided { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .al-index-footer { padding: 0.75rem 1.5rem; border-top: 1px solid #f1f5f9; background: #f8fafc; border-radius: 0 0 10px 10px; }
    .bl-action-btn {
        background: none; border: none; width: 32px; height: 32px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.9rem; cursor: pointer; transition: all 0.15s ease; color: #64748b;
    }
    .bl-action-btn:hover { background: #f1f5f9; color: #0f172a; }
    .bl-action-btn.view:hover { background: #dbeafe; color: #1d4ed8; }
    .void-reason-text { color:#64748b; font-size:0.82rem; max-width:300px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    @media (max-width:768px) {
        .al-filter-bar { gap:0.5rem; }
        .al-filter-group { width:calc(50% - 0.25rem); }
        .al-filter-group .form-control,
        .al-filter-group .form-select { width:100%; }
        .al-table tbody td { padding:0.5rem 0.75rem; font-size:0.85rem; }
        th:nth-child(3), td:nth-child(3),
        th:nth-child(5), td:nth-child(5),
        th:nth-child(6), td:nth-child(6),
        th:nth-child(7), td:nth-child(7) { display:none; }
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
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapseVoided">
        <i class="bi bi-funnel me-1"></i>{{ __('bills.filters.filter') }}
    </button>
</div>

<form method="GET" action="{{ route('bills.voided') }}" id="perPageForm">
    @foreach($filters as $key => $value)
        @if($value && !in_array($key, ['_token', '_method', 'page', 'per_page']))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <div class="al-card">
        <div class="al-card-header">
            <span class="al-card-title"><i class="bi bi-file-earmark-x me-1"></i>{{ __('bills.stats.voided_bills') }}</span>
        </div>
        <div class="collapse filter-collapse-mobile {{ !empty(array_filter($filters)) ? 'show' : '' }}" id="filterCollapseVoided">
            <div class="al-filter-bar">
                <div class="al-filter-group" style="flex:1;min-width:200px;">
                    <span class="al-filter-label">{{ __('bills.search.customer') }}</span>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="{{ __('bills.search.placeholder') }}">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('bills.filters.month') }}</span>
                    <input type="month" name="month" value="{{ $filters['month'] ?? '' }}" class="form-control">
                </div>
                <div style="padding-top:1.1rem;display:flex;gap:0.4rem;">
                    <button type="submit" class="al-apply-btn">{{ __('bills.filters.filter') }}</button>
                    <a href="{{ route('bills.voided') }}" class="al-reset-btn">{{ __('bills.filters.clear') }}</a>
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
                    <th>{{ __('bills.fields.voided_by') }}</th>
                    <th>{{ __('bills.fields.voided_at') }}</th>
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
                        <span class="bl-badge bl-badge-voided">{{ __('bills.status.voided') }}</span>
                    </td>
                    <td style="color:#94a3b8;font-size:0.82rem;">{{ $bill->voidedBy?->name ?? '-' }}</td>
                    <td style="color:#94a3b8;font-size:0.82rem;">{{ optional($bill->voided_at)?->format('M d, Y H:i') ?? '-' }}</td>
                    <td class="text-center" style="white-space:nowrap;" onclick="event.stopPropagation()">
                        <a href="{{ route('bills.show', $bill) }}" class="bl-action-btn view" title="{{ __('bills.actions.view') }}">
                            <i class="bi bi-eye"></i>
                        </a>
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

<script>
document.querySelectorAll('.al-table tbody tr[data-href]').forEach(tr => {
    tr.addEventListener('click', e => {
        if(e.target.closest('.dropdown') || e.target.closest('button') || e.target.closest('a')) return;
        window.location = tr.dataset.href;
    });
});
</script>
@endsection
