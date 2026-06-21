@extends('layouts.app')

@section('title', $item->name . ' — ' . __('inventory.actions.serials'))
@section('page-title', $item->name)

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('inventory.index') }}">{{ __('inventory.title') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ __('inventory.actions.serials') }}</span>
</div>
@endsection

@section('actions')
    <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary">{{ __('inventory.actions.back') }}</a>
@endsection

@section('content')
<style>
    .inv-serial-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .inv-serial-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.5rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
        border-radius: 10px 10px 0 0;
    }
    .inv-serial-section-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #64748b;
    }
    .inv-serial-body { padding: 0; }
    .inv-serial-table { width: 100%; border-collapse: collapse; }
    .inv-serial-table th {
        padding: 0.4rem 0.75rem;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .inv-serial-table td {
        padding: 0.5rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #374151;
        vertical-align: middle;
    }
    .inv-serial-table tr:last-child td { border-bottom: none; }
    .inv-action-btn {
        background: none;
        border: none;
        padding: 0.3rem 0.4rem;
        border-radius: 6px;
        color: #94a3b8;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        font-size: 0.875rem;
        line-height: 1;
    }
    .inv-action-btn:hover { background: #f1f5f9; }
    .inv-action-btn.edit:hover { color: #d97706; }
    .inv-action-btn.del:hover { color: #dc2626; }
    .inv-serial-form-label {
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 0.35rem;
    }
    .inv-serial-form-body { padding: 1rem; }
    .inv-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 1.25rem;
        background: #f8fafc;
        border-bottom: 1px solid #f1f5f9;
        border-radius: 10px 10px 0 0;
    }
    .inv-modal-header-title {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #64748b;
    }
    .inv-modal-body { padding: 1rem 1.25rem; }
    .inv-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
        padding: 0 1.25rem 1rem;
    }
    .inv-modal-input {
        border: 1px solid #e2e8f0;
        background: #fff;
        font-size: 0.875rem;
    }
    .inv-modal-input:focus {
        border-color: #0f4c81;
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    /* Mobile: hide less-important columns */
    @media (max-width: 575px) {
        .inv-serial-table th.col-customer,
        .inv-serial-table td.col-customer,
        .inv-serial-table th.col-warranty,
        .inv-serial-table td.col-warranty { display: none; }
    }
    /* Mobile: stack form above table */
    @media (max-width: 991px) {
        .serials-form-col { order: -1; }
    }
</style>

<div class="row g-3">
    {{-- Add Serials form — moves to top on mobile --}}
    @can('manage_inventory')
    <div class="col-lg-4 serials-form-col">
        <div class="inv-serial-card">
            <div class="inv-serial-section">
                <span class="inv-serial-section-label">{{ __('inventory.serials.add') }}</span>
            </div>
            <div class="inv-serial-form-body">
                <form method="POST" action="{{ route('inventory.serials.store', $item) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="inv-serial-form-label">{{ __('inventory.serials.serial_numbers') }} <span class="text-danger">*</span></label>
                        <textarea name="serial_numbers" rows="5" class="form-control form-control-sm" placeholder="SN-001&#10;SN-002&#10;SN-003" required></textarea>
                        <div class="form-text" style="font-size:0.75rem;">{{ __('inventory.serials.one_per_line') }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="inv-serial-form-label">{{ __('inventory.serials.warranty_expiry') }}</label>
                        <input type="date" name="warranty_expiry" class="form-control form-control-sm">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">{{ __('inventory.serials.add_button') }}</button>
                </form>
            </div>
        </div>
    </div>
    @endcan

    {{-- Serials table --}}
    <div class="col-lg-8">
        <div class="inv-serial-card">
            <div class="inv-serial-section">
                <span class="inv-serial-section-label">{{ __('inventory.actions.serials') }} ({{ $serials->total() }})</span>
                <span class="badge" style="background:#d1e7dd;color:#0f5132;font-size:0.7rem;padding:3px 8px;border-radius:4px;">
                    {{ $inStockCount }} {{ __('inventory.serials.in_stock') }}
                </span>
            </div>
            <div class="inv-serial-body table-responsive">
                <table class="inv-serial-table">
                    <thead>
                        <tr>
                            <th>{{ __('inventory.serials.serial_number') }}</th>
                            <th>{{ __('inventory.serials.status') }}</th>
                            <th class="col-customer">{{ __('inventory.serials.customer') }}</th>
                            <th class="col-warranty">{{ __('inventory.serials.warranty') }}</th>
                            <th style="width:1%;">{{ __('inventory.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($serials as $serial)
                        <tr>
                            <td><code style="font-size:0.8rem;color:#0f4c81;">{{ $serial->serial_number }}</code></td>
                            <td>
                                @php
                                    $statusColors = [
                                        'in_stock'  => ['bg' => '#d1e7dd', 'text' => '#0f5132'],
                                        'installed' => ['bg' => '#cfe2ff', 'text' => '#084298'],
                                        'damaged'   => ['bg' => '#f8d7da', 'text' => '#842029'],
                                        'returned'  => ['bg' => '#fff3cd', 'text' => '#664d03'],
                                        'disposed'  => ['bg' => '#e2e3e5', 'text' => '#41464b'],
                                    ];
                                    $sc = $statusColors[$serial->status] ?? ['bg' => '#e2e3e5', 'text' => '#41464b'];
                                @endphp
                                <span class="badge" style="background:{{ $sc['bg'] }};color:{{ $sc['text'] }};font-size:0.7rem;padding:3px 8px;border-radius:4px;">{{ __('inventory.statuses.' . $serial->status) }}</span>
                            </td>
                            <td class="col-customer">
                                @if($serial->customer)
                                    <a href="{{ route('customers.show', $serial->customer) }}" style="font-size:0.875rem;">{{ $serial->customer->name }}</a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="col-warranty text-muted" style="font-size:0.8rem;">{{ $serial->warranty_expiry?->format('M d, Y') ?: '—' }}</td>
                            <td>
                                @can('manage_inventory')
                                <button class="inv-action-btn edit" data-bs-toggle="modal" data-bs-target="#editSerial{{ $serial->id }}" title="{{ __('inventory.actions.edit') }}"><i class="bi bi-pencil"></i></button>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-3 text-muted">{{ __('inventory.serials.no_serials') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">
            {{ $serials->links('vendor.pagination.bootstrap-5-custom', ['perPage' => 15]) }}
        </div>
    </div>
</div>

@foreach($item->serials as $serial)
<div class="modal fade" id="editSerial{{ $serial->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width:400px;width:calc(100% - 2rem);">
        <div class="modal-content" style="border-radius:10px;border:1px solid #e2e8f0;">
            <form method="POST" action="{{ route('inventory.serials.update', $serial) }}">
                @csrf @method('PATCH')
                <div class="inv-modal-header">
                    <span class="inv-modal-header-title">{{ $serial->serial_number }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="width:0.5rem;height:0.5rem;"></button>
                </div>
                <div class="inv-modal-body">
                    <div class="mb-3">
                        <label class="inv-serial-form-label">{{ __('inventory.serials.status') }}</label>
                        <select name="status" class="form-select form-select-sm inv-modal-input" required>
                            <option value="in_stock"  {{ $serial->status === 'in_stock'  ? 'selected' : '' }}>In Stock</option>
                            <option value="installed" {{ $serial->status === 'installed' ? 'selected' : '' }}>Installed</option>
                            <option value="damaged"   {{ $serial->status === 'damaged'   ? 'selected' : '' }}>Damaged</option>
                            <option value="returned"  {{ $serial->status === 'returned'  ? 'selected' : '' }}>Returned</option>
                            <option value="disposed"  {{ $serial->status === 'disposed'  ? 'selected' : '' }}>Disposed</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="inv-serial-form-label">{{ __('inventory.serials.notes') }}</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm inv-modal-input">{{ $serial->notes }}</textarea>
                    </div>
                </div>
                <div class="inv-modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('inventory.actions.update') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection
