@extends('layouts.app')

@section('title', __('inventory.title'))
@section('page-title', __('inventory.title'))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('inventory.title') }}</span>
</div>
@endsection

@section('actions')
    @can('manage_inventory')
    <a href="{{ route('inventory.create') }}" class="btn btn-primary">
        <span class="d-none d-sm-inline">{{ __('inventory.actions.add_item') }}</span>
        <i class="bi bi-plus-lg d-sm-none"></i>
    </a>
    <a href="{{ route('inventory.categories') }}" class="btn btn-outline-secondary">
        <span class="d-none d-sm-inline">{{ __('inventory.actions.categories') }}</span>
        <i class="bi bi-folder d-sm-none"></i>
    </a>
    @endcan
@endsection

@section('content')
@php
    $biller = \App\Support\Tenant::get();
    $billerSettings = \App\Models\BillerSetting::where('tenant_id', $biller->id)->first();
    $currencyDisplay = $billerSettings?->currency_display ?? 'code';
    $currencySymbol = $currencyDisplay === 'code' ? 'ETB' : __('currency.birr');
@endphp
<style>
    .cu-index-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .cu-index-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.1rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #fafbfc;
        border-radius: 10px 10px 0 0;
        flex-wrap: wrap;
        gap: 0.75rem;
    }
    .cu-index-filters {
        display: flex;
        align-items: flex-end;
        gap: 1rem;
        padding: 0.9rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
        flex-wrap: wrap;
    }
    .cu-filter-group { display: flex; flex-direction: column; gap: 0.25rem; }
    .cu-filter-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
    }
    .cu-filter-group .form-control,
    .cu-filter-group .form-select {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-size: 0.85rem;
        padding: 0.35rem 0.65rem;
        background: #fff;
        min-width: 140px;
    }
    .cu-filter-group .form-control:focus,
    .cu-filter-group .form-select:focus {
        border-color: #0f4c81;
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    .cu-apply-btn { background:#0f4c81; color:#fff; border:none; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; cursor:pointer; transition:background 0.15s; white-space:nowrap; text-decoration:none; display:inline-flex;align-items:center; }
    .cu-apply-btn:hover { background:#0d3d6b; }
    .cu-reset-btn { background:#fff; color:#64748b; border:1px solid #e2e8f0; border-radius:6px; font-size:0.82rem; font-weight:600; padding:0.38rem 1rem; text-decoration:none; display:inline-flex;align-items:center; }
    .cu-reset-btn:hover { border-color:#0f4c81; color:#0f4c81; }
    .cu-table { width: 100%; border-collapse: collapse; }
    .cu-table th {
        padding: 0.6rem 1rem;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .cu-table td {
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #374151;
        vertical-align: middle;
    }
    .cu-table tr:last-child td { border-bottom: none; }
    .cu-table tr:hover td { background: #fafbff; }
    .cu-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .cu-badge-active { background: #dcfce7; color: #166534; }
    .cu-badge-inactive { background: #f1f5f9; color: #64748b; }
    .cu-action-btn {
        background: none;
        border: none;
        padding: 0.3rem 0.4rem;
        border-radius: 5px;
        cursor: pointer;
        font-size: 1rem;
        transition: background 0.12s, color 0.12s;
        color: #94a3b8;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
    }
    .cu-action-btn:hover { background: #f1f5f9; }
    .cu-action-btn.view:hover  { color: #0f4c81; }
    .cu-action-btn.edit:hover  { color: #d97706; }
    .cu-action-btn.serial:hover   { color: #0f4c81; }
    .cu-action-btn.del:hover   { color: #dc2626; }
    .cu-index-footer {
        padding: 0.75rem 1.5rem;
        border-top: 1px solid #f1f5f9;
        background: #f8fafc;
        border-radius: 0 0 10px 10px;
    }
    @media (max-width: 992px) {
        .table-responsive {
            overflow-x: auto !important;
        }
        .cu-index-topbar { flex-wrap: wrap; gap: 0.75rem; padding: 0.9rem 1rem; }
        .cu-index-topbar .d-flex { width: 100%; }
        .cu-index-filters { gap: 0.6rem; padding: 0.75rem 1rem; }
        .cu-filter-group .form-control,
        .cu-filter-group .form-select { min-width: 100%; }
        .cu-filter-group { width: 100%; }
        .cu-index-filters .d-flex { width: 100%; }
        .cu-table th:nth-child(2),
        .cu-table td:nth-child(2),
        .cu-table th:nth-child(6),
        .cu-table td:nth-child(6) { display: none; }
    }
    @media (max-width: 576px) {
        .cu-table th:nth-child(4),
        .cu-table td:nth-child(4),
        .cu-table th:nth-child(5),
        .cu-table td:nth-child(5) { display: none; }
    }
    @media (min-width:992px) {
        .filter-collapse-mobile { display: block !important; }
    }
</style>

<div style="display:flex; justify-content:flex-start; padding:0.5rem 0;">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapseInventory">
        <i class="bi bi-funnel me-1"></i>{{ __('meter_readings.filters.filter') }}
    </button>
</div>

<form method="GET" action="{{ route('inventory.index') }}">
    <div class="cu-index-card">
        <div class="collapse filter-collapse-mobile {{ !empty(array_filter(request()->only(['category', 'stock', 'search']))) ? 'show' : '' }}" id="filterCollapseInventory">
            <div class="cu-index-filters">
                <div class="cu-filter-group" style="flex:2;min-width:200px;">
                    <span class="cu-filter-label">{{ __('inventory.filter.search') }}</span>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('inventory.filter.search_placeholder') }}">
                </div>
                <div class="cu-filter-group" style="flex:1;min-width:140px;">
                    <span class="cu-filter-label">{{ __('inventory.filter.category') }}</span>
                    <select name="category" class="form-select">
                        <option value="">{{ __('inventory.filter.all_categories') }}</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cu-filter-group" style="flex:1;min-width:140px;">
                    <span class="cu-filter-label">{{ __('inventory.filter.stock') }}</span>
                    <select name="stock" class="form-select">
                        <option value="">{{ __('inventory.filter.all_stock') }}</option>
                        <option value="low" {{ request('stock') == 'low' ? 'selected' : '' }}>{{ __('inventory.filter.low_stock') }}</option>
                        <option value="out" {{ request('stock') == 'out' ? 'selected' : '' }}>{{ __('inventory.filter.out_of_stock') }}</option>
                    </select>
                </div>
                <div style="display:flex;gap:0.5rem;padding-top:1.1rem;">
                    <button type="submit" class="cu-apply-btn"><i class="bi bi-search me-1"></i>{{ __('customers.search.filter') }}</button>
                    <a href="{{ route('inventory.index') }}" class="cu-reset-btn">{{ __('customers.search.reset') }}</a>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="cu-table">
                <thead>
                    <tr>
                        <th>{{ __('inventory.table.item') }}</th>
                        <th>{{ __('inventory.table.category') }}</th>
                        <th>{{ __('inventory.table.sku') }}</th>
                        <th>{{ __('inventory.table.stock') }}</th>
                        <th>{{ __('inventory.table.unit_cost') }}</th>
                        <th>{{ __('inventory.table.value') }}</th>
                        <th>{{ __('inventory.table.status') }}</th>
                        <th class="text-center" style="width:1%;">{{ __('inventory.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                    <tr data-href="{{ route('inventory.show', $item) }}" style="cursor:pointer;">
                        <td>
                            <div class="fw-medium">{{ $item->name }}</div>
                            @if($item->description)
                                <div class="small text-muted">{{ Str::limit($item->description, 50) }}</div>
                            @endif
                        </td>
                        <td><span class="badge bg-light text-dark">{{ $item->category->name }}</span></td>
                        <td><code class="small">{{ $item->sku ?: '—' }}</code></td>
                        <td>
                            <span class="fw-semibold {{ $item->isLowStock() ? 'text-danger' : '' }}">{{ $item->current_stock }}</span>
                            <span class="small text-muted">{{ $item->category->unit ?: 'pcs' }}</span>
                            @if($item->isLowStock())
                                <span class="cu-badge cu-badge-inactive ms-1">{{ __('inventory.labels.low') }}</span>
                            @endif
                        </td>
                        <td>{{ $item->unit_cost ? $currencySymbol . ' ' . number_format($item->unit_cost, 2) : '—' }}</td>
                        <td>{{ $currencySymbol . ' ' . number_format($item->stockValue(), 2) }}</td>
                        <td>
                            @if($item->is_active)
                                <span class="cu-badge cu-badge-active">{{ __('inventory.labels.active') }}</span>
                            @else
                                <span class="cu-badge cu-badge-inactive">{{ __('inventory.labels.inactive') }}</span>
                            @endif
                        </td>
                        <td class="text-center" style="white-space:nowrap;" onclick="event.stopPropagation()">
                            <!-- Desktop: Inline buttons -->
                            <div class="d-none d-md-inline">
                                <a href="{{ route('inventory.show', $item) }}" class="cu-action-btn view" title="{{ __('inventory.actions.view') }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('inventory.serials', $item) }}" class="cu-action-btn serial" title="{{ __('inventory.actions.serials') }}">
                                    <i class="bi bi-upc-scan"></i>
                                </a>
                                @can('manage_inventory')
                                <a href="{{ route('inventory.edit', $item) }}" class="cu-action-btn edit" title="{{ __('inventory.actions.edit') }}">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="cu-action-btn del" data-bs-toggle="modal" data-bs-target="#deleteItemModal{{ $item->id }}" title="{{ __('inventory.actions.delete') }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                                @endcan
                            </div>
                            <!-- Mobile: Dropdown -->
                            <div class="dropdown d-md-none">
                                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="{{ route('inventory.show', $item) }}"><i class="bi bi-eye me-2"></i>{{ __('inventory.actions.view') }}</a></li>
                                    <li><a class="dropdown-item" href="{{ route('inventory.serials', $item) }}"><i class="bi bi-upc-scan me-2"></i>{{ __('inventory.actions.serials') }}</a></li>
                                    @can('manage_inventory')
                                    <li><a class="dropdown-item" href="{{ route('inventory.edit', $item) }}"><i class="bi bi-pencil me-2"></i>{{ __('inventory.actions.edit') }}</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteItemModal{{ $item->id }}">
                                            <i class="bi bi-trash me-2"></i>{{ __('inventory.actions.delete') }}
                                        </button>
                                    </li>
                                    @endcan
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted">{{ __('inventory.no_items') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="cu-index-footer">
            {{ $items->links('vendor.pagination.bootstrap-5-custom', ['perPage' => $perPage]) }}
        </div>
    </div>
</form>

@can('manage_inventory')
@foreach($items as $item)
<div class="modal fade" id="deleteItemModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:10px;border:1px solid #e2e8f0;">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:0.75rem 1.25rem;background:#f8fafc;border-bottom:1px solid #f1f5f9;border-radius:10px 10px 0 0;">
                <span style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#64748b;">{{ __('inventory.actions.delete') }}</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div style="padding:1.25rem;text-align:center;">
                <div style="width:48px;height:48px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-4"></i>
                </div>
                <p class="fw-semibold text-danger mb-1">{{ __('inventory.confirm.delete') }}</p>
                <p class="text-muted small mb-0"><strong>{{ $item->name }}</strong></p>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:0.5rem;padding:0 1.25rem 1.25rem;">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
                <form method="POST" action="{{ route('inventory.destroy', $item) }}" class="d-inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">{{ __('inventory.actions.delete') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endforeach
@endcan

<script>
document.querySelectorAll('.cu-table tbody tr[data-href]').forEach(tr => {
    tr.addEventListener('click', e => {
        if(e.target.closest('.dropdown') || e.target.closest('button') || e.target.closest('a')) return;
        window.location = tr.dataset.href;
    });
});
</script>
@endsection
