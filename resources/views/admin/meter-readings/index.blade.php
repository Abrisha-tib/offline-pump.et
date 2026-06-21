@extends('layouts.app')

@section('title', __('meter_readings.title'))
@section('page-title')
    <div class="d-flex justify-content-between align-items-center w-100">
        <span>{{ __('meter_readings.title') }}</span>
        <div class="d-flex gap-2 d-md-none">
            <a href="{{ route('meter-readings.unbilled') }}" class="btn btn-sm btn-outline-info" title="{{ __('meter_readings.unbilled.title') }}">
                <i class="bi bi-file-earmark-text"></i>
            </a>
            <a href="{{ route('meter-readings.flagged') }}" class="btn btn-sm btn-outline-danger" title="{{ __('meter_readings.flagged.title') }}">
                <i class="bi bi-exclamation-triangle"></i>
            </a>
            <a href="{{ route('meter-readings.csv.upload') }}" class="btn btn-sm btn-outline-secondary" title="{{ __('meter_readings.actions.upload_csv') }}">
                <i class="bi bi-upload"></i>
            </a>
            <div class="btn-group">
                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="csv"><i class="bi bi-filetype-csv me-2"></i>CSV</a></li>
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="xlsx"><i class="bi bi-filetype-xlsx me-2"></i>Excel</a></li>
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="pdf"><i class="bi bi-filetype-pdf me-2"></i>PDF</a></li>
                </ul>
            </div>
        </div>
    </div>
@endsection

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('app.nav.meter_readings') }}</span>
</div>
@endsection

@section('actions')
    @can('create_meter_readings')
    <a href="{{ route('meter-readings.create') }}" class="btn btn-primary" title="{{ __('meter_readings.actions.add_manual') }}">
        <span class="d-none d-sm-inline">{{ __('meter_readings.actions.add_manual') }}</span>
        <i class="bi bi-plus-lg d-sm-none"></i>
    </a>
    @endcan
    <a href="{{ route('meter-readings.unbilled') }}" class="btn btn-outline-info d-none d-md-inline" title="{{ __('meter_readings.unbilled.title') }}">
        <span class="d-none d-sm-inline">{{ __('meter_readings.unbilled.title') }}</span>
        <i class="bi bi-file-earmark-text d-sm-none"></i>
    </a>
    <a href="{{ route('meter-readings.flagged') }}" class="btn btn-outline-danger d-none d-md-inline" title="{{ __('meter_readings.flagged.title') }}">
        <span class="d-none d-sm-inline">{{ __('meter_readings.flagged.title') }}</span>
        <i class="bi bi-exclamation-triangle d-sm-none"></i>
    </a>
    @can('create_meter_readings')
    <a href="{{ route('meter-readings.csv.upload') }}" class="btn btn-outline-secondary d-none d-md-inline" title="{{ __('meter_readings.actions.upload_csv') }}">
        <span class="d-none d-sm-inline">{{ __('meter_readings.actions.upload_csv') }}</span>
        <i class="bi bi-upload d-sm-none"></i>
    </a>
    <div class="btn-group d-none d-md-inline">
        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="d-none d-sm-inline">{{ __('meter_readings.actions.export') }}</span>
            <i class="bi bi-download d-sm-none"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="csv"><i class="bi bi-filetype-csv me-2"></i>CSV</a></li>
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="xlsx"><i class="bi bi-filetype-xlsx me-2"></i>Excel</a></li>
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#exportModal" data-export-format="pdf"><i class="bi bi-filetype-pdf me-2"></i>PDF</a></li>
        </ul>
    </div>
    @endcan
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
    .mr-badge { display:inline-flex; align-items:center; gap:0.25rem; padding:0.2rem 0.6rem; border-radius:4px; font-size:0.75rem; font-weight:600; }
    .mr-badge-pending { background:#fffbeb; color:#d97706; }
    .mr-badge-flagged { background:#fee2e2; color:#b91c1c; }
    .mr-badge-approved { background:#eff6ff; color:#1d4ed8; }
    .mr-badge-billed { background:#f0fdf4; color:#15803d; }
    .al-index-footer { padding: 0.75rem 1.5rem; border-top: 1px solid #f1f5f9; background: #f8fafc; border-radius: 0 0 10px 10px; }
    .mr-action-btn {
        background: none; border: none; width: 32px; height: 32px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.9rem; cursor: pointer; transition: all 0.15s ease; color: #64748b;
    }
    .mr-action-btn:hover { background: #f1f5f9; color: #0f172a; }
    .mr-action-btn.view:hover { background: #dbeafe; color: #1d4ed8; }
    .mr-action-btn.edit:hover { background: #fef9c3; color: #a16207; }
    .mr-action-btn.del:hover { background: #fee2e2; color: #dc2626; }
    @media (max-width:768px) {
        .al-filter-bar { gap:0.5rem; }
        .al-filter-group { width:calc(50% - 0.25rem); }
        .al-filter-group .form-control,
        .al-filter-group .form-select { width:100%; }
        .al-table tbody td { padding:0.5rem 0.75rem; font-size:0.85rem; }
        th:nth-child(3), td:nth-child(3), th:nth-child(4), td:nth-child(4), th:nth-child(5), td:nth-child(5), th:nth-child(6), td:nth-child(6), th:nth-child(9), td:nth-child(9) { display:none; }
    }
    @media (max-width:576px) {
        .al-filter-group { width:100%; }
        .al-table tbody td { padding:0.5rem 0.5rem; font-size:0.8rem; }
        th:nth-child(7), td:nth-child(7) { display:none; }
    }
    @media (min-width:992px) {
        .filter-collapse-mobile { display: block !important; }
    }
</style>

<div style="display:flex; justify-content:flex-start; padding:0.5rem 0;">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapseIndex">
        <i class="bi bi-funnel me-1"></i>{{ __('meter_readings.filters.filter') }}
    </button>
</div>

<form method="GET" action="{{ route('meter-readings.index') }}" id="perPageForm">
    @foreach($filters as $key => $value)
        @if($value && !in_array($key, ['_token', '_method', 'page', 'per_page']))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <div class="al-card">
        <div class="al-card-header">
            <span class="al-card-title"><i class="bi bi-speedometer2 me-1"></i>{{ __('meter_readings.title') }}</span>
        </div>
        <div class="collapse filter-collapse-mobile {{ !empty(array_filter($filters)) ? 'show' : '' }}" id="filterCollapseIndex">
            <div class="al-filter-bar">
                <div class="al-filter-group" style="flex:1;min-width:200px;">
                    <span class="al-filter-label">{{ __('meter_readings.filters.status') }}</span>
                    <select name="status" class="form-select">
                        <option value="">{{ __('meter_readings.filters.all') }}</option>
                        <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>{{ __('meter_readings.status.pending') }}</option>
                        <option value="flagged" @selected(($filters['status'] ?? '') === 'flagged')>{{ __('meter_readings.status.flagged') }}</option>
                        <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>{{ __('meter_readings.status.approved') }}</option>
                        <option value="billed" @selected(($filters['status'] ?? '') === 'billed')>{{ __('meter_readings.status.billed') }}</option>
                    </select>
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
                    <a href="{{ route('meter-readings.index') }}" class="al-reset-btn">{{ __('meter_readings.filters.reset') }}</a>
                </div>
            </div>
        </div>

        <div class="table-responsive">
        <table class="al-table">
            <thead>
                <tr>
                    <th style="width:40px;">{{ __('meter_readings.table.number') }}</th>
                    <th>{{ __('meter_readings.table.customer') }}</th>
                    <th>{{ __('meter_readings.table.meter_no') }}</th>
                    <th>{{ __('meter_readings.table.previous_reading') }}</th>
                    <th>{{ __('meter_readings.table.current_reading') }}</th>
                    <th>{{ __('meter_readings.table.consumption') }}</th>
                    <th>{{ __('meter_readings.table.reading_date') }}</th>
                    <th>{{ __('meter_readings.table.status') }}</th>
                    <th>{{ __('meter_readings.table.reader') }}</th>
                    <th class="text-center" style="width:1%;">{{ __('meter_readings.table.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($readings as $reading)
                <tr data-href="{{ route('meter-readings.show', $reading) }}" style="cursor:pointer;">
                    <td class="text-muted">{{ ($readings->currentPage() - 1) * $readings->perPage() + $loop->iteration }}</td>
                    <td>
                        <div style="font-weight:600;font-size:0.875rem;">{{ $reading->customer->name ?? '-' }}</div>
                    </td>
                    <td style="color:#94a3b8;font-size:0.82rem;">{{ $reading->customer->meter_no ?? '-' }}</td>
                    <td style="font-family:monospace;font-size:0.85rem;">{{ number_format($reading->previous_reading, 2) }}</td>
                    <td style="font-family:monospace;font-size:0.85rem;font-weight:600;">{{ number_format($reading->current_reading, 2) }}</td>
                    <td style="font-weight:600;">{{ number_format($reading->consumption, 2) }}</td>
                    <td style="color:#94a3b8;font-size:0.82rem;">{{ $reading->reading_date->format('M d, Y') }}</td>
                    <td>
                        @if($reading->status === 'pending')
                            <span class="mr-badge mr-badge-pending">{{ __('meter_readings.status.' . $reading->status) }}</span>
                        @elseif($reading->status === 'flagged')
                            <span class="mr-badge mr-badge-flagged">{{ __('meter_readings.status.' . $reading->status) }}</span>
                        @elseif($reading->status === 'approved')
                            <span class="mr-badge mr-badge-approved">{{ __('meter_readings.status.' . $reading->status) }}</span>
                        @else
                            <span class="mr-badge mr-badge-billed">{{ __('meter_readings.status.' . $reading->status) }}</span>
                        @endif
                    </td>
                    <td style="color:#94a3b8;font-size:0.82rem;">{{ $reading->reader->name ?? '-' }}</td>
                    <td class="text-center" style="white-space:nowrap;" onclick="event.stopPropagation()">
                        <!-- Desktop: Inline buttons -->
                        <div class="d-none d-md-inline">
                            <a href="{{ route('meter-readings.show', $reading) }}" class="mr-action-btn view" title="{{ __('meter_readings.actions.view') }}">
                                <i class="bi bi-eye"></i>
                            </a>
                            @can('edit_meter_readings')
                            <a href="{{ route('meter-readings.edit', $reading) }}" class="mr-action-btn edit" title="{{ __('meter_readings.actions.edit') }}">
                                <i class="bi bi-pencil"></i>
                            </a>
                            @endcan
                            @can('delete_meter_readings')
                            @if(!$reading->bill_id)
                            <button type="button" class="mr-action-btn del" data-bs-toggle="modal" data-bs-target="#deleteModal{{ $reading->id }}" title="{{ __('meter_readings.actions.delete') }}">
                                <i class="bi bi-trash"></i>
                            </button>
                            @endif
                            @endcan
                        </div>
                        <!-- Mobile: Dropdown -->
                        <div class="dropdown d-md-none">
                            <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('meter-readings.show', $reading) }}"><i class="bi bi-eye me-2"></i>{{ __('meter_readings.actions.view') }}</a></li>
                                @can('edit_meter_readings')
                                <li><a class="dropdown-item" href="{{ route('meter-readings.edit', $reading) }}"><i class="bi bi-pencil me-2"></i>{{ __('meter_readings.actions.edit') }}</a></li>
                                @endcan
                                @can('delete_meter_readings')
                                @if(!$reading->bill_id)
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal{{ $reading->id }}">
                                        <i class="bi bi-trash me-2"></i>{{ __('meter_readings.actions.delete') }}
                                    </button>
                                </li>
                                @endif
                                @endcan
                            </ul>
                        </div>
                    </td>
                </tr>

                <!-- Delete Confirmation Modal -->
                @can('delete_meter_readings')
                @if(!$reading->bill_id)
                <div class="modal fade" id="deleteModal{{ $reading->id }}" tabindex="-1" aria-labelledby="deleteModalLabel{{ $reading->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header border-0">
                                <h5 class="modal-title" id="deleteModalLabel{{ $reading->id }}">{{ __('meter_readings.modal.delete_title') }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="text-center mb-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="text-danger" viewBox="0 0 16 16">
                                        <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                                    </svg>
                                </div>
                                <p class="mb-1 fw-semibold text-danger">{{ __('meter_readings.modal.delete_confirm') }}</p>
                                <p class="text-muted small mb-0">
                                    <strong>{{ $reading->customer->name ?? '-' }}</strong> ({{ $reading->reading_date->format('M d, Y') }})
                                </p>
                                <p class="text-danger small mt-2 mb-0 fw-bold">{{ __('meter_readings.modal.delete_warning') }}</p>
                            </div>
                            <div class="modal-footer border-0">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('meter_readings.modal.cancel') }}</button>
                                <form method="POST" action="{{ route('meter-readings.destroy', $reading) }}" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">{{ __('meter_readings.modal.delete') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
                @endcan
                @empty
                <tr><td colspan="9" style="text-align:center;padding:2rem;color:#94a3b8;">{{ __('meter_readings.table.no_results') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="al-index-footer">
        {{ $readings->links('vendor.pagination.bootstrap-5-custom', ['perPage' => $perPage]) }}
    </div>
    </div>
</form>

<div class="modal fade" id="exportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:40px;height:40px;background:#dbeafe;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-download text-primary fs-5"></i>
                    </div>
                    <h5 class="modal-title mb-0">{{ __('meter_readings.export.title') }}</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="{{ route('meter-readings.export', 'csv') }}" id="exportForm">
                <div class="modal-body pt-3">
                    <p class="text-muted mb-3" style="font-size:0.85rem;">{{ __('meter_readings.export.help') }}</p>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-muted">{{ __('meter_readings.filters.month') }}</label>
                            <select name="month" class="form-select">
                                <option value="">{{ __('meter_readings.filters.all') }}</option>
                                @foreach(range(1, 12) as $m)
                                    <option value="{{ $m }}">{{ DateTime::createFromFormat('!m', $m)->format('F') }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted">{{ __('meter_readings.filters.year') }}</label>
                            <select name="year" class="form-select">
                                <option value="">{{ __('meter_readings.filters.all') }}</option>
                                @foreach(range(now()->year, now()->year - 4) as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @foreach(request()->query() as $key => $value)
                        @if($value && !in_array($key, ['month', 'year', 'format']))
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('meter_readings.modal.cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="exportSubmitBtn">
                        <i class="bi bi-download me-1"></i>{{ __('meter_readings.actions.export') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.al-table tbody tr[data-href]').forEach(tr => {
    tr.addEventListener('click', e => {
        if(e.target.closest('.dropdown') || e.target.closest('button') || e.target.closest('a')) return;
        window.location = tr.dataset.href;
    });
});

document.getElementById('exportModal').addEventListener('show.bs.modal', function (event) {
    const trigger = event.relatedTarget;
    const format = trigger && trigger.dataset.exportFormat ? trigger.dataset.exportFormat : 'csv';
    const form = document.getElementById('exportForm');
    const baseAction = form.getAttribute('action').replace(/\/[^\/]+$/, '');
    form.setAttribute('action', baseAction + '/' + format);
});

// Update delete forms to use httpClient for retry logic
document.querySelectorAll('form[action*="meter-readings.destroy"]').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = this.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Deleting...';
        
        window.http.delete(this.action)
            .then(() => {
                window.location.href = '{{ route('meter-readings.index') }}';
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerHTML = '{{ __('meter_readings.modal.delete') }}';
            });
    });
});
</script>
@endsection
