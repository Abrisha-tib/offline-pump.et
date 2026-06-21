@extends('layouts.app')

@section('title', $item->name)
@section('page-title', $item->name)

@section('actions')
    <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('inventory.actions.back') }}</a>
    @can('manage_inventory')
    <a href="{{ route('inventory.edit', $item) }}" class="btn btn-primary btn-sm">{{ __('inventory.actions.edit') }}</a>
    @endcan
@endsection

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('inventory.index') }}">{{ __('inventory.title') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ $item->name }}</span>
</div>
@endsection

@section('content')
@php
    $billerSettings = \App\Models\BillerSetting::where('tenant_id', \App\Support\Tenant::id())->first();
    $currencyDisplay = $billerSettings?->currency_display ?? 'code';
    $currencySymbol = $currencyDisplay === 'code' ? 'ETB' : __('currency.birr');
@endphp
<style>
    .inv-show-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .inv-show-meta {
        padding: 1rem;
        background: #fafbfc;
        border-bottom: 1px solid #f1f5f9;
        border-radius: 10px 10px 0 0;
    }
    .inv-show-meta-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #94a3b8;
        margin-bottom: 0.2rem;
    }
    .inv-show-meta-value {
        font-size: 0.925rem;
        font-weight: 500;
        color: #1e293b;
    }
    .inv-show-section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.5rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
    }
    .inv-show-section-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #64748b;
    }
    .inv-show-table { width: 100%; border-collapse: collapse; }
    .inv-show-table th {
        padding: 0.4rem 0.75rem;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .inv-show-table td {
        padding: 0.5rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #374151;
        vertical-align: middle;
    }
    .inv-show-table tr:last-child td { border-bottom: none; }
    .inv-show-table .amount-cell {
        font-variant-numeric: tabular-nums;
        text-align: right;
    }
    .inv-show-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 1rem;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 0 0 10px 10px;
    }
    @media (max-width: 767px) {
        .inv-show-meta { padding: 1rem; }
        .inv-show-section-header { padding: 0.6rem 1rem; }
        .inv-show-footer { flex-wrap: wrap; gap: 0.5rem; padding: 0.75rem 1rem; }
    }
</style>

<div class="row g-2">
    <div class="col-lg-4">
        <div class="inv-show-card">
            <div class="inv-show-meta">
                <h5 class="mb-1" style="font-size:1.05rem;font-weight:600;color:#1e293b;">{{ $item->name }}</h5>
                <p class="text-muted" style="font-size:0.8rem;margin-bottom:1rem;">{{ $item->category->name }}</p>

                <div class="d-flex justify-content-between border-bottom py-2">
                    <span class="inv-show-meta-label" style="margin-bottom:0;">{{ __('inventory.show.sku') }}</span>
                    <span class="inv-show-meta-value">{{ $item->sku ?: '—' }}</span>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span class="inv-show-meta-label" style="margin-bottom:0;">{{ __('inventory.show.current_stock') }}</span>
                    <span class="inv-show-meta-value {{ $item->isLowStock() ? 'text-danger' : 'text-success' }}">{{ $item->current_stock }}</span>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span class="inv-show-meta-label" style="margin-bottom:0;">{{ __('inventory.show.reorder_level') }}</span>
                    <span class="inv-show-meta-value">{{ $item->reorder_level }}</span>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span class="inv-show-meta-label" style="margin-bottom:0;">{{ __('inventory.show.unit_cost') }}</span>
                    <span class="inv-show-meta-value">{{ $item->unit_cost ? $currencySymbol . ' ' . number_format($item->unit_cost, 2) : '—' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="inv-show-meta-label" style="margin-bottom:0;">{{ __('inventory.show.stock_value') }}</span>
                    <span class="inv-show-meta-value" style="font-weight:700;">{{ $currencySymbol . ' ' . number_format($item->stockValue(), 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="inv-show-card">
            <div class="inv-show-section-header">
                <span class="inv-show-section-label">{{ __('inventory.show.movements') }}</span>
                <span class="fw-semibold" style="font-size:0.82rem; color:#64748b;">
                    {{ $item->movements->count() }} {{ __('inventory.show.entries') }}
                </span>
            </div>

            <div class="table-responsive">
                <table class="inv-show-table">
                    <thead>
                        <tr>
                            <th style="width:140px;">{{ __('inventory.movements.date') }}</th>
                            <th style="width:110px;">{{ __('inventory.movements.type') }}</th>
                            <th class="amount-cell" style="width:70px;">{{ __('inventory.movements.qty') }}</th>
                            <th class="amount-cell" style="width:70px;">{{ __('inventory.movements.balance') }}</th>
                            <th>{{ __('inventory.movements.notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($item->movements as $movement)
                        <tr>
                            <td class="text-muted" style="font-size:0.8rem;">{{ $movement->created_at->format('M d, Y H:i') }}</td>
                            <td>
                                @php
                                    $typeColors = [
                                        'purchase' => ['bg' => '#d1e7dd', 'text' => '#0f5132'],
                                        'installation' => ['bg' => '#f8d7da', 'text' => '#842029'],
                                        'adjustment' => ['bg' => '#fff3cd', 'text' => '#664d03'],
                                        'damage' => ['bg' => '#f8d7da', 'text' => '#842029'],
                                        'return' => ['bg' => '#cff4fc', 'text' => '#055160'],
                                    ];
                                    $colors = $typeColors[$movement->type] ?? ['bg' => '#e2e3e5', 'text' => '#41464b'];
                                    $isPositive = $movement->quantity > 0;
                                @endphp
                                <span class="badge" style="background:{{ $colors['bg'] }};color:{{ $colors['text'] }};font-size:0.7rem;padding:3px 8px;border-radius:4px;">{{ $movement->type }}</span>
                            </td>
                            <td class="amount-cell">
                                <span class="fw-semibold {{ $isPositive ? 'text-success' : 'text-danger' }}">{{ $isPositive ? '+' : '' }}{{ $movement->quantity }}</span>
                            </td>
                            <td class="amount-cell fw-medium">{{ $movement->balance_after }}</td>
                            <td class="text-muted small">{{ $movement->notes ?: '—' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-3 text-muted">{{ __('inventory.no_movements') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
