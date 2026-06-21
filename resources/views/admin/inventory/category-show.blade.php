@extends('layouts.app')

@section('title', $category->name)
@section('page-title', $category->name)

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('inventory.index') }}">{{ __('inventory.title') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('inventory.categories') }}">{{ __('inventory.categories.title') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ $category->name }}</span>
</div>
@endsection

@section('actions')
    <a href="{{ route('inventory.categories') }}" class="btn btn-outline-secondary btn-sm">{{ __('inventory.actions.back') }}</a>
    @can('manage_inventory')
    <a href="{{ route('inventory.categories.edit', $category) }}" class="btn btn-primary btn-sm">{{ __('inventory.actions.edit') }}</a>
    @endcan
@endsection

@section('content')
@php
    $billerSettings = \App\Models\BillerSetting::where('tenant_id', \App\Support\Tenant::id())->first();
    $currencySymbol = ($billerSettings?->currency_display ?? 'code') === 'code' ? 'ETB' : __('currency.birr');
@endphp
<style>
    .inv-show-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .inv-detail-row { display:flex; justify-content:space-between; align-items:center; padding:0.6rem 0; border-bottom:1px solid #f1f5f9; }
    .inv-detail-row:last-child { border-bottom:none; }
    .inv-detail-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .inv-detail-value { font-size:0.875rem; font-weight:500; color:#1e293b; }
    .inv-section-header { display:flex; justify-content:space-between; align-items:center; padding:0.5rem 1rem; background:#f8fafc; border-bottom:1px solid #f1f5f9; }
    .inv-section-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#64748b; }
    .inv-items-table { width:100%; border-collapse:collapse; }
    .inv-items-table th { padding:0.4rem 0.75rem; font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; background:#f8fafc; border-bottom:1px solid #e2e8f0; white-space:nowrap; }
    .inv-items-table td { padding:0.55rem 0.75rem; border-bottom:1px solid #f1f5f9; font-size:0.875rem; color:#374151; vertical-align:middle; }
    .inv-items-table tr:last-child td { border-bottom:none; }
    .inv-items-table tr:hover td { background:#fafbff; }
    .inv-items-table tbody tr { cursor:pointer; }
    .inv-action-btn { background:none; border:none; padding:0.3rem 0.4rem; border-radius:6px; color:#94a3b8; cursor:pointer; display:inline-flex; align-items:center; font-size:0.875rem; line-height:1; text-decoration:none; }
    .inv-action-btn:hover { background:#f1f5f9; }
    .inv-action-btn.view:hover { color:#0f4c81; }
    .inv-action-btn.edit:hover { color:#d97706; }
    @media (max-width:575px) {
        .inv-items-table th.col-sku, .inv-items-table td.col-sku,
        .inv-items-table th.col-value, .inv-items-table td.col-value { display:none; }
    }
</style>

<div class="row g-3">

    {{-- Left: Category details --}}
    <div class="col-lg-4">
        <div class="inv-show-card">
            <div style="padding:1.25rem 1.5rem;background:#fafbfc;border-bottom:1px solid #f1f5f9;">
                <div style="font-size:1.05rem;font-weight:700;color:#1e293b;margin-bottom:0.15rem;">{{ $category->name }}</div>
                @if($category->description)
                    <div style="font-size:0.82rem;color:#64748b;">{{ $category->description }}</div>
                @endif
            </div>
            <div style="padding:0.5rem 1.5rem 1rem;">
                <div class="inv-detail-row">
                    <span class="inv-detail-label">{{ __('inventory.categories.tracking') }}</span>
                    @php
                        $tc = match($category->tracking_type) {
                            'quantity' => ['bg' => '#e0e7ff', 'text' => '#3730a3'],
                            'serial'   => ['bg' => '#dcfce7', 'text' => '#166534'],
                            default    => ['bg' => '#f1f5f9', 'text' => '#64748b'],
                        };
                    @endphp
                    <span class="badge" style="background:{{ $tc['bg'] }};color:{{ $tc['text'] }};font-size:0.72rem;padding:3px 10px;border-radius:4px;">
                        {{ __('inventory.tracking_types.' . $category->tracking_type) }}
                    </span>
                </div>
                <div class="inv-detail-row">
                    <span class="inv-detail-label">{{ __('inventory.categories.unit') }}</span>
                    <span class="inv-detail-value">{{ $category->unit ?: '—' }}</span>
                </div>
                <div class="inv-detail-row">
                    <span class="inv-detail-label">{{ __('inventory.categories.items') }}</span>
                    <span class="inv-detail-value fw-bold">{{ $category->items_count }}</span>
                </div>
                <div class="inv-detail-row">
                    <span class="inv-detail-label">{{ __('inventory.show.total_stock') }}</span>
                    <span class="inv-detail-value fw-bold">
                        {{ $items->sum('current_stock') }} {{ $category->unit ?: 'pcs' }}
                    </span>
                </div>
                <div class="inv-detail-row">
                    <span class="inv-detail-label">{{ __('inventory.show.stock_value') }}</span>
                    <span class="inv-detail-value fw-bold">
                        {{ $currencySymbol }} {{ number_format($items->sum(fn($i) => $i->stockValue()), 2) }}
                    </span>
                </div>
            </div>
        </div>

        @can('manage_inventory')
        <div class="d-flex gap-2 mt-3">
            <a href="{{ route('inventory.categories.edit', $category) }}" class="btn btn-outline-primary btn-sm flex-fill">
                <i class="bi bi-pencil me-1"></i>{{ __('inventory.actions.edit') }}
            </a>
            <button type="button" class="btn btn-outline-danger btn-sm flex-fill" data-bs-toggle="modal" data-bs-target="#deleteCategoryModal">
                <i class="bi bi-trash me-1"></i>{{ __('inventory.actions.delete') }}
            </button>
        </div>
        @endcan
    </div>

    {{-- Right: Items in this category --}}
    <div class="col-lg-8">
        <div class="inv-show-card">
            <div class="inv-section-header">
                <span class="inv-section-label">{{ __('inventory.title') }}</span>
                <div class="d-flex align-items-center gap-2">
                    <span style="font-size:0.82rem;color:#64748b;">{{ $items->total() }} {{ __('inventory.categories.items') }}</span>
                    @can('manage_inventory')
                    <a href="{{ route('inventory.create') }}?category={{ $category->id }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i>{{ __('inventory.actions.add_item') }}
                    </a>
                    @endcan
                </div>
            </div>
            <div class="table-responsive">
                <table class="inv-items-table">
                    <thead>
                        <tr>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th class="col-sku">{{ __('inventory.table.sku') }}</th>
                            <th>{{ __('inventory.table.stock') }}</th>
                            <th class="col-value">{{ __('inventory.table.value') }}</th>
                            <th>{{ __('inventory.table.status') }}</th>
                            <th style="width:1%;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr data-href="{{ route('inventory.show', $item) }}">
                            <td>
                                <div class="fw-medium">{{ $item->name }}</div>
                                @if($item->description)
                                    <div class="small text-muted">{{ Str::limit($item->description, 45) }}</div>
                                @endif
                            </td>
                            <td class="col-sku"><code style="font-size:0.78rem;">{{ $item->sku ?: '—' }}</code></td>
                            <td>
                                <span class="fw-semibold {{ $item->isLowStock() ? 'text-danger' : '' }}">{{ $item->current_stock }}</span>
                                @if($item->isLowStock())
                                    <span class="badge ms-1" style="background:#fee2e2;color:#dc2626;font-size:0.65rem;padding:2px 6px;border-radius:4px;">{{ __('inventory.labels.low') }}</span>
                                @endif
                            </td>
                            <td class="col-value text-muted" style="font-size:0.82rem;">{{ $currencySymbol }} {{ number_format($item->stockValue(), 2) }}</td>
                            <td>
                                @if($item->is_active)
                                    <span class="badge" style="background:#dcfce7;color:#166534;font-size:0.7rem;padding:3px 8px;border-radius:4px;">{{ __('inventory.labels.active') }}</span>
                                @else
                                    <span class="badge" style="background:#f1f5f9;color:#64748b;font-size:0.7rem;padding:3px 8px;border-radius:4px;">{{ __('inventory.labels.inactive') }}</span>
                                @endif
                            </td>
                            <td onclick="event.stopPropagation()">
                                <a href="{{ route('inventory.show', $item) }}" class="inv-action-btn view" title="{{ __('inventory.actions.view') }}"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">{{ __('inventory.no_items') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
            <div style="padding:0.75rem 1rem;border-top:1px solid #f1f5f9;background:#f8fafc;">
                {{ $items->links('vendor.pagination.bootstrap-5-custom', ['perPage' => 15]) }}
            </div>
            @endif
        </div>
    </div>
</div>

@can('manage_inventory')
<div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-hidden="true">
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
                <p class="text-muted small mb-0"><strong>{{ $category->name }}</strong></p>
                @if($category->items_count > 0)
                    <p class="text-danger small mt-2 mb-0">⚠️ This category has {{ $category->items_count }} item(s). Delete them first.</p>
                @endif
            </div>
            <div style="display:flex;justify-content:flex-end;gap:0.5rem;padding:0 1.25rem 1.25rem;">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
                @if($category->items_count === 0)
                <form method="POST" action="{{ route('inventory.categories.destroy', $category) }}" class="d-inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">{{ __('inventory.actions.delete') }}</button>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endcan

@push('scripts')
<script>
document.querySelectorAll('.inv-items-table tbody tr[data-href]').forEach(tr => {
    tr.addEventListener('click', e => {
        if (e.target.closest('button') || e.target.closest('a')) return;
        window.location = tr.dataset.href;
    });
});
</script>
@endpush
@endsection
