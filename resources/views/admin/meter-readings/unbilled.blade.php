@extends('layouts.app')

@section('title', __('meter_readings.unbilled.title'))
@section('page-title', __('meter_readings.unbilled.title'))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('meter-readings.index') }}">{{ __('app.nav.meter_readings') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('meter_readings.unbilled.title') }}</span>
</div>
@endsection

@section('actions')
    <a href="{{ route('meter-readings.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.back') }}</a>
@endsection

@section('content')
<style>
    .al-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; margin-bottom:1.25rem; }
    .al-card-header { display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1.25rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:0.5rem; }
    .al-card-title { font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b; }
    .al-table { width:100%; border-collapse:collapse; }
    .al-table thead tr { background:#f8fafc; }
    .al-table thead th { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; padding:0.65rem 1rem; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
    .al-table tbody td { padding:0.65rem 1rem; font-size:0.875rem; border-bottom:1px solid #f1f5f9; color:#374151; }
    .al-table tbody tr:last-child td { border-bottom:none; }
    .al-table tbody tr { cursor: pointer; }
    .al-table tbody tr:hover td { background:#fafbff; }
    .al-paginate { padding:0.65rem 1.25rem; background:#fafbfc; border-top:1px solid #f1f5f9; font-size:0.82rem; }
    .mr-action-btn {
        background: none; border: none; width: 32px; height: 32px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.9rem; cursor: pointer; transition: all 0.15s ease; color: #64748b;
        text-decoration: none;
    }
    .mr-action-btn:hover { background: #f1f5f9; color: #0f172a; }
    .mr-action-btn.view:hover { background: #dbeafe; color: #1d4ed8; }
    .mr-action-btn.gen:hover { background: #dcfce7; color: #166534; }
    .al-card .form-check-input { width:1.1em; height:1.1em; border-color:#cbd5e1; }
    .al-card .form-check-input:checked { background-color:#0f4c81; border-color:#0f4c81; }
    .badge { display:inline-block; padding:1px 5px; border-radius:3px; font-size:0.7rem; font-weight:500; white-space:nowrap; }
    .badge-pending { background:#fef9c3; color:#a16207; }
    .badge-flagged { background:#fee2e2; color:#dc2626; }
    .badge-approved { background:#dbeafe; color:#1d4ed8; }
    .badge-billed { background:#dcfce7; color:#166534; }
    .al-filter-bar { display:flex; align-items:flex-end; gap:0.75rem; padding:0.85rem 1.25rem; background:#f8fafc; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; }
    .al-filter-group { display:flex; flex-direction:column; gap:0.2rem; }
    .al-filter-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .al-filter-group .form-control,
    .al-filter-group .form-select { border:1px solid #e2e8f0; border-radius:6px; font-size:0.85rem; padding:0.4rem 0.7rem; background:#fff; color:#374151; transition:border-color 0.15s, box-shadow 0.15s; }
    .al-filter-group .form-control:focus,
    .al-filter-group .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); outline:none !important; }
    .al-apply-btn { background:#0f4c81; color:#fff; border:none; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; cursor:pointer; transition:background 0.15s; white-space:nowrap; }
    .al-apply-btn:hover { background:#0d3d6b; }
    .al-reset-btn { background:#fff; color:#64748b; border:1px solid #e2e8f0; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; text-decoration:none; }
    @media (max-width:768px) {
        .al-filter-bar { gap:0.5rem; }
        .al-filter-group { width:calc(50% - 0.25rem); }
        .al-filter-group .form-control,
        .al-filter-group .form-select { width:100%; }
        .al-table tbody td { padding:0.5rem 0.75rem; font-size:0.85rem; }
        th:nth-child(4), td:nth-child(4), th:nth-child(5), td:nth-child(5) { display:none; }
    }
    @media (min-width:992px) {
        .filter-collapse-mobile { display: block !important; }
    }
    @media (max-width:576px) {
        .al-table tbody td { padding:0.5rem 0.5rem; font-size:0.8rem; }
        th:nth-child(6), td:nth-child(6) { display:none; }
    }
</style>

<div style="display:flex; justify-content:flex-start; padding:0.5rem 0;">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapseUnbilled">
        <i class="bi bi-funnel me-1"></i>{{ __('meter_readings.filters.filter') }}
    </button>
</div>
<div class="collapse filter-collapse-mobile {{ !empty(array_filter($filters)) ? 'show' : '' }}" id="filterCollapseUnbilled">
    <form method="GET" action="{{ route('meter-readings.unbilled') }}">
        <div class="al-filter-bar">
            <div class="al-filter-group" style="flex:2;min-width:220px;">
                <span class="al-filter-label">{{ __('meter_readings.filters.customer') }}</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="{{ __('meter_readings.filters.customer') }}...">
            </div>
            <div class="al-filter-group" style="flex:1;min-width:200px;">
                <span class="al-filter-label">{{ __('meter_readings.filters.reading_date') }}</span>
                <input type="date" name="reading_date" value="{{ $filters['reading_date'] ?? '' }}" class="form-control">
            </div>
            <div class="al-filter-group" style="flex:1;min-width:120px;">
                <span class="al-filter-label">{{ __('meter_readings.filters.month') }}</span>
                <select name="month" class="form-select">
                    <option value="">{{ __('meter_readings.filters.all') }}</option>
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" @selected(($filters['month'] ?? '') == $m)>{{ DateTime::createFromFormat('!m', $m)->format('F') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="al-filter-group" style="flex:1;min-width:120px;">
                <span class="al-filter-label">{{ __('meter_readings.filters.year') }}</span>
                <select name="year" class="form-select">
                    <option value="">{{ __('meter_readings.filters.all') }}</option>
                    @foreach(range(now()->year, now()->year - 4) as $y)
                        <option value="{{ $y }}" @selected(($filters['year'] ?? '') == $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div style="padding-top:1.1rem;display:flex;gap:0.4rem;flex-wrap:wrap;">
                <button type="submit" class="al-apply-btn">{{ __('meter_readings.filters.filter') }}</button>
                <a href="{{ route('meter-readings.unbilled') }}" class="al-reset-btn">{{ __('meter_readings.filters.reset') }}</a>
            </div>
        </div>
    </form>
</div>

<form method="POST" action="{{ route('meter-readings.bulk-bill') }}" id="bulkGenerateForm">
    @csrf
    <div class="al-card">
        <div class="al-card-header">
            <div class="form-check d-flex align-items-center gap-2" style="margin-bottom:0;">
                <input type="checkbox" class="form-check-input" id="selectAll">
                <label class="form-check-label" for="selectAll" style="font-size:0.85rem;font-weight:600;color:#374151;">{{ __('meter_readings.bulk.select_all') }}</label>
            </div>
            <button type="submit" class="btn btn-primary btn-sm" id="bulkGenerateBtn" disabled>
                <i class="bi bi-receipt me-1"></i>{{ __('meter_readings.bulk.generate_selected') }} (<span id="selectedCount">0</span>)
            </button>
        </div>
        <div class="table-responsive">
            <table class="al-table">
                <thead>
                    <tr>
                        <th style="width:40px;"></th>
                        <th>{{ __('meter_readings.table.customer') }}</th>
                        <th>{{ __('meter_readings.table.meter_no') }}</th>
                        <th>{{ __('meter_readings.table.current_reading') }}</th>
                        <th>{{ __('meter_readings.table.consumption') }}</th>
                        <th>{{ __('meter_readings.table.reading_date') }}</th>
                        <th>{{ __('meter_readings.table.status') }}</th>
                        <th class="text-center" style="width:1%;">{{ __('meter_readings.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($readings as $reading)
                    <tr data-url="{{ route('meter-readings.show', $reading) }}">
                        <td style="vertical-align:middle;" onclick="event.stopPropagation();">
                            <input type="checkbox" class="form-check-input reading-checkbox" name="reading_ids[]" value="{{ $reading->id }}">
                        </td>
                        <td>
                            <div style="font-weight:600;font-size:0.875rem;">{{ $reading->customer->name ?? '-' }}</div>
                            <div style="font-size:0.78rem;color:#94a3b8;">{{ $reading->customer->reference_code ?? '' }}</div>
                        </td>
                        <td style="color:#94a3b8;font-size:0.82rem;">{{ $reading->customer->meter_no ?? '-' }}</td>
                        <td style="font-weight:600;">{{ number_format($reading->current_reading, 2) }}</td>
                        <td style="font-weight:600;">{{ number_format($reading->consumption, 2) }}</td>
                        <td style="color:#94a3b8;font-size:0.82rem;">{{ $reading->reading_date->format('M d, Y') }}</td>
                        <td>
                            @php $statusColor = match($reading->status) { 'pending' => 'badge-pending', 'flagged' => 'badge-flagged', 'approved' => 'badge-approved', 'billed' => 'badge-billed', default => 'badge-pending' }; @endphp
                            <span class="badge {{ $statusColor }}">{{ __('meter_readings.status.' . $reading->status) }}</span>
                        </td>
                        <td class="text-center" style="white-space:nowrap;" onclick="event.stopPropagation();">
                            <div class="d-none d-md-inline">
                                @if($reading->status === 'pending')
                                    <form method="POST" action="{{ route('meter-readings.bill', $reading) }}" class="d-inline" onsubmit="return confirm('{{ __('meter_readings.actions.generate_bill_confirm') }}')">
                                        @csrf
                                        <button type="submit" class="mr-action-btn gen" title="{{ __('meter_readings.actions.generate_bill') }}"><i class="bi bi-receipt"></i></button>
                                    </form>
                                @endif
                                <a href="{{ route('meter-readings.show', $reading) }}" class="mr-action-btn view" title="{{ __('meter_readings.actions.view') }}"><i class="bi bi-eye"></i></a>
                            </div>
                            <div class="dropdown d-md-none">
                                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @if($reading->status === 'pending')
                                        <li>
                                            <form method="POST" action="{{ route('meter-readings.bill', $reading) }}" class="d-inline" onsubmit="return confirm('{{ __('meter_readings.actions.generate_bill_confirm') }}')">
                                                @csrf
                                                <button type="submit" class="dropdown-item"><i class="bi bi-receipt me-2"></i>{{ __('meter_readings.actions.generate_bill') }}</button>
                                            </form>
                                        </li>
                                    @endif
                                    <li><a class="dropdown-item" href="{{ route('meter-readings.show', $reading) }}"><i class="bi bi-eye me-2"></i>{{ __('meter_readings.actions.view') }}</a></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" style="text-align:center;padding:2rem;color:#94a3b8;">{{ __('meter_readings.table.no_results') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>

<form method="GET" action="{{ route('meter-readings.unbilled') }}" id="perPageForm">
    @foreach($filters as $key => $value)
        @if($value && !in_array($key, ['_token', '_method', 'page', 'per_page']))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach
    <div class="al-paginate">{{ $readings->links('vendor.pagination.bootstrap-5-custom', ['perPage' => $perPage]) }}</div>
</form>

<script>
    const selectAllCheckbox = document.getElementById('selectAll');
    const readingCheckboxes = document.querySelectorAll('.reading-checkbox');
    const bulkGenerateBtn = document.getElementById('bulkGenerateBtn');
    const selectedCountSpan = document.getElementById('selectedCount');

    function updateSelectedCount() {
        const checked = document.querySelectorAll('.reading-checkbox:checked').length;
        selectedCountSpan.textContent = checked;
        bulkGenerateBtn.disabled = checked === 0;
    }

    selectAllCheckbox.addEventListener('change', () => {
        readingCheckboxes.forEach(cb => cb.checked = selectAllCheckbox.checked);
        updateSelectedCount();
    });

    readingCheckboxes.forEach(cb => {
        cb.addEventListener('change', () => {
            const allChecked = document.querySelectorAll('.reading-checkbox:checked').length === readingCheckboxes.length;
            selectAllCheckbox.checked = allChecked;
            selectAllCheckbox.indeterminate = !allChecked && document.querySelectorAll('.reading-checkbox:checked').length > 0;
            updateSelectedCount();
        });
    });

    // Row click → navigate to reading detail
    document.querySelectorAll('.al-table tbody tr[data-url]').forEach(row => {
        row.addEventListener('click', function(e) {
            // Note: do not include 'form' — the outer bulk form wraps the whole table
            if (e.target.closest('a, button, .dropdown-menu, input[type="checkbox"]')) return;
            window.location.href = this.dataset.url;
        });
    });
</script>
@endsection
