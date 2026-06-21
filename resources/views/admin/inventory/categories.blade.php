@extends('layouts.app')

@section('title', __('inventory.categories.title'))
@section('page-title', __('inventory.categories.title'))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('inventory.index') }}">{{ __('inventory.title') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('inventory.categories.title') }}</span>
</div>
@endsection

@section('actions')
    <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary">{{ __('inventory.actions.back') }}</a>
    @can('manage_inventory')
    <a href="{{ route('inventory.categories.create') }}" class="btn btn-primary">
        <span class="d-none d-sm-inline">{{ __('inventory.categories.add') }}</span>
        <i class="bi bi-plus-lg d-sm-none"></i>
    </a>
    @endcan
@endsection

@section('content')
<style>
    .inv-cat-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; }
    .inv-cat-section {
        display:flex; justify-content:space-between; align-items:center;
        padding:0.5rem 1rem; border-bottom:1px solid #f1f5f9;
        background:#f8fafc; border-radius:10px 10px 0 0;
    }
    .inv-cat-section-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#64748b; }
    .inv-cat-table { width:100%; border-collapse:collapse; }
    .inv-cat-table th {
        padding:0.4rem 0.75rem; font-size:0.7rem; font-weight:700;
        text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8;
        background:#f8fafc; border-bottom:1px solid #e2e8f0;
    }
    .inv-cat-table td {
        padding:0.5rem 0.75rem; border-bottom:1px solid #f1f5f9;
        font-size:0.875rem; color:#374151; vertical-align:middle;
    }
    .inv-cat-table tr:last-child td { border-bottom:none; }
    .inv-action-btn {
        background:none; border:none; padding:0.3rem 0.4rem; border-radius:6px;
        color:#94a3b8; cursor:pointer; display:inline-flex; align-items:center;
        font-size:0.875rem; line-height:1; text-decoration:none;
    }
    .inv-action-btn:hover { background:#f1f5f9; }
    .inv-action-btn.view:hover { color:#0f4c81; }
    .inv-action-btn.edit:hover { color:#d97706; }
    .inv-action-btn.del:hover  { color:#dc2626; }
    /* Hide less important columns on small screens */
    @media (max-width:575px) {
        .inv-cat-table th.col-unit, .inv-cat-table td.col-unit,
        .inv-cat-table th.col-items, .inv-cat-table td.col-items { display:none; }
    }
    .cu-index-filters {
        display:flex; align-items:flex-end; gap:1rem;
        padding:0.9rem 1.5rem; border-bottom:1px solid #f1f5f9;
        background:#f8fafc; flex-wrap:wrap;
    }
    .cu-filter-group { display:flex; flex-direction:column; gap:0.25rem; }
    .cu-filter-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .cu-filter-group .form-control,
    .cu-filter-group .form-select {
        border:1px solid #e2e8f0; border-radius:6px; font-size:0.85rem;
        padding:0.35rem 0.65rem; background:#fff; min-width:140px;
    }
    .cu-filter-group .form-control:focus,
    .cu-filter-group .form-select:focus { border-color:#0f4c81; box-shadow:0 0 0 3px rgba(15,76,129,0.08); }
    .cu-apply-btn { background:#0f4c81; color:#fff; border:none; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; cursor:pointer; transition:background 0.15s; white-space:nowrap; text-decoration:none; display:inline-flex; align-items:center; }
    .cu-apply-btn:hover { background:#0d3d6b; }
    .cu-reset-btn { background:#fff; color:#64748b; border:1px solid #e2e8f0; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; text-decoration:none; display:inline-flex; align-items:center; }
    .cu-reset-btn:hover { border-color:#0f4c81; color:#0f4c81; }
    @media (max-width:992px) {
        .cu-index-filters { gap:0.6rem; padding:0.75rem 1rem; }
        .cu-filter-group .form-control,
        .cu-filter-group .form-select { min-width:100%; }
        .cu-filter-group { width:100%; }
        .cu-index-filters .d-flex { width:100%; }
    }
    @media (min-width:992px) {
        .filter-collapse-mobile { display:block !important; }
    }
</style>

<div style="display:flex;justify-content:flex-start;padding:0.5rem 0;">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapseCategories">
        <i class="bi bi-funnel me-1"></i>{{ __('meter_readings.filters.filter') }}
    </button>
</div>

<form method="GET" action="{{ route('inventory.categories') }}">
<div class="inv-cat-card">
    <div class="collapse filter-collapse-mobile {{ request()->hasAny(['search', 'tracking']) ? 'show' : '' }}" id="filterCollapseCategories">
        <div class="cu-index-filters">
            <div class="cu-filter-group" style="flex:2;min-width:200px;">
                <span class="cu-filter-label">{{ __('inventory.filter.search') }}</span>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('inventory.filter.search_placeholder') }}">
            </div>
            <div class="cu-filter-group" style="flex:1;min-width:140px;">
                <span class="cu-filter-label">{{ __('inventory.categories.tracking') }}</span>
                <select name="tracking" class="form-select">
                    <option value="">{{ __('inventory.filter.all_categories') }}</option>
                    <option value="quantity" {{ request('tracking') === 'quantity' ? 'selected' : '' }}>{{ __('inventory.tracking_types.quantity') }}</option>
                    <option value="serial"   {{ request('tracking') === 'serial'   ? 'selected' : '' }}>{{ __('inventory.tracking_types.serial') }}</option>
                </select>
            </div>
            <div style="display:flex;gap:0.5rem;padding-top:1.1rem;">
                <button type="submit" class="cu-apply-btn"><i class="bi bi-search me-1"></i>{{ __('customers.search.filter') }}</button>
                <a href="{{ route('inventory.categories') }}" class="cu-reset-btn">{{ __('customers.search.reset') }}</a>
            </div>
        </div>
    </div>

    <div class="inv-cat-section">
        <span class="inv-cat-section-label">{{ __('inventory.categories.title') }}</span>
        <span class="fw-semibold" style="font-size:0.82rem;color:#64748b;">{{ $categories->total() }}</span>
    </div>
    <div class="table-responsive">
        <table class="inv-cat-table">
            <thead>
                <tr>
                    <th>{{ __('inventory.categories.name') }}</th>
                    <th>{{ __('inventory.categories.tracking') }}</th>
                    <th class="col-unit">{{ __('inventory.categories.unit') }}</th>
                    <th class="col-items">{{ __('inventory.categories.items') }}</th>
                    @can('manage_inventory')
                    <th style="width:1%;">{{ __('inventory.table.actions') }}</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $cat)
                <tr data-href="{{ route('inventory.categories.show', $cat) }}" style="cursor:pointer;">
                    <td>
                        <div class="fw-medium">{{ $cat->name }}</div>
                        @if($cat->description)
                            <div class="small text-muted">{{ Str::limit($cat->description, 40) }}</div>
                        @endif
                    </td>
                    <td>
                        @php
                            $tc = match($cat->tracking_type) {
                                'quantity' => ['bg' => '#e0e7ff', 'text' => '#3730a3'],
                                'serial'   => ['bg' => '#dcfce7', 'text' => '#166534'],
                                default    => ['bg' => '#f1f5f9', 'text' => '#64748b'],
                            };
                        @endphp
                        <span class="badge" style="background:{{ $tc['bg'] }};color:{{ $tc['text'] }};font-size:0.7rem;padding:3px 8px;border-radius:4px;">
                            {{ __('inventory.tracking_types.' . $cat->tracking_type) }}
                        </span>
                    </td>
                    <td class="col-unit text-muted">{{ $cat->unit ?: '—' }}</td>
                    <td class="col-items">{{ $cat->items_count }}</td>
                    @can('manage_inventory')
                    <td onclick="event.stopPropagation()">
                        {{-- Desktop: inline icon buttons --}}
                        <div class="d-none d-md-flex gap-1">
                            <a href="{{ route('inventory.categories.show', $cat) }}" class="inv-action-btn view" title="{{ __('inventory.actions.view') }}">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('inventory.categories.edit', $cat) }}" class="inv-action-btn edit" title="{{ __('inventory.actions.edit') }}">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button type="button" class="inv-action-btn del" data-bs-toggle="modal" data-bs-target="#deleteCategoryModal{{ $cat->id }}" title="{{ __('inventory.actions.delete') }}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                        {{-- Mobile: three-dot dropdown --}}
                        <div class="dropdown d-md-none">
                            <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="{{ route('inventory.categories.show', $cat) }}">
                                        <i class="bi bi-eye me-2"></i>{{ __('inventory.actions.view') }}
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('inventory.categories.edit', $cat) }}">
                                        <i class="bi bi-pencil me-2"></i>{{ __('inventory.actions.edit') }}
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteCategoryModal{{ $cat->id }}">
                                        <i class="bi bi-trash me-2"></i>{{ __('inventory.actions.delete') }}
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </td>
                    @endcan
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-3 text-muted">{{ __('inventory.no_categories') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:0.75rem 1.5rem;border-top:1px solid #f1f5f9;background:#f8fafc;border-radius:0 0 10px 10px;">
        {{ $categories->links('vendor.pagination.bootstrap-5-custom', ['perPage' => 15]) }}
    </div>
</div>
</form>

@can('manage_inventory')
@foreach($categories as $cat)
<div class="modal fade" id="deleteCategoryModal{{ $cat->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width:400px;width:calc(100% - 2rem);">
        <div class="modal-content" style="border-radius:10px;border:1px solid #e2e8f0;">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:0.75rem 1.25rem;background:#f8fafc;border-bottom:1px solid #f1f5f9;border-radius:10px 10px 0 0;">
                <span style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#64748b;">{{ __('inventory.actions.delete') }}</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div style="padding:1.25rem;text-align:center;">
                <div style="width:48px;height:48px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-4"></i>
                </div>
                <p class="fw-semibold text-danger mb-1">{{ __('inventory.confirm.delete_category') }}</p>
                <p class="text-muted small mb-0"><strong>{{ $cat->name }}</strong></p>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:0.5rem;padding:0 1.25rem 1.25rem;">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
                <form method="POST" action="{{ route('inventory.categories.destroy', $cat) }}" class="d-inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">{{ __('inventory.actions.delete') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endforeach
@endcan

@push('scripts')
<script>
document.querySelectorAll('.inv-cat-table tbody tr[data-href]').forEach(tr => {
    tr.addEventListener('click', e => {
        if (e.target.closest('button') || e.target.closest('a')) return;
        window.location = tr.dataset.href;
    });
});
</script>
@endpush
@endsection
