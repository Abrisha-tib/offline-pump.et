@extends('layouts.app')

@section('title', __('misc_charges.show.title', ['code' => $charge->charge_code]))
@section('page-title', __('misc_charges.show.title', ['code' => $charge->charge_code]))



@section('actions')
    <a href="{{ route('misc-charges.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('app.actions.back') }}</a>
    @if($charge->isPending())
    <a href="{{ route('misc-charges.edit', $charge) }}" class="btn btn-primary btn-sm">{{ __('app.actions.edit') }}</a>
    @endif
@endsection

@section('content')
<style>
    .mc-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .mc-meta { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .mc-meta-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; margin-bottom:0.2rem; }
    .mc-meta-value { font-size:0.925rem; font-weight:500; color:#1e293b; }
    .mc-meta-value a { color:#0f4c81; text-decoration:none; }
    .mc-meta-value a:hover { text-decoration:underline; }
    .mc-section-header { display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1.5rem; border-bottom:1px solid #f1f5f9; background:#f8fafc; }
    .mc-section-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#64748b; }
    .mc-info-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem 1.5rem; padding:1.25rem 1.5rem; }
    .mc-info-item { display:flex; flex-direction:column; gap:0.15rem; }
    .mc-info-label { font-size:0.72rem; font-weight:600; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; }
    .mc-info-val { font-size:0.95rem; font-weight:600; color:#1e293b; }
    .mc-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    .mc-badge { display:inline-flex; align-items:center; gap:0.25rem; padding:0.2rem 0.6rem; border-radius:4px; font-size:0.75rem; font-weight:600; }
    .mc-badge-paid { background:#f0fdf4; color:#15803d; }
    .mc-badge-pending { background:#fffbeb; color:#d97706; }
    .mc-badge-cancelled { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .mc-badge-voided { background:#fee2e2; color:#dc2626; border:1px solid #fecaca; }
    .mc-alert { display:flex; align-items:flex-start; gap:0.6rem; border-radius:8px; padding:0.65rem 1rem; font-size:0.85rem; margin-bottom:1rem; }
    .mc-alert-info { background:#eff6ff; border:1px solid #dbeafe; color:#1d4ed8; }
    @media (max-width:767px) {
        .mc-meta { padding:1rem; }
        .mc-meta-label { font-size:0.65rem; margin-bottom:0.1rem; }
        .mc-meta-value { font-size:0.875rem; }
        .mc-section-header { padding:0.6rem 1rem; }
        .mc-info-grid { padding:1rem; }
        .mc-footer { padding:0.75rem 1rem; }
        .mc-alert { margin:1rem; }
    }
</style>

{{-- Telebirr raw request --}}
@if(session('telebirr_raw_request'))
<div class="mc-alert mc-alert-info">
    <i class="bi bi-info-circle-fill mt-1"></i>
    <div style="flex:1;">
        <strong>{{ __('misc_charges.show.telebirr_initiated') }}</strong>
        <div class="mt-2" style="font-family:monospace;font-size:0.75rem;word-break:break-all;">{{ session('telebirr_raw_request') }}</div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" style="font-size:0.6rem;"></button>
</div>
@endif

<div class="row justify-content-center">
    <div class="col-12 col-xl-9">
        <div class="mc-card">

            <!-- Meta -->
            <div class="mc-meta">
                <div class="row g-2 g-md-3">
                    <div class="col-12 col-md-4">
                        <div class="mc-meta-label">{{ __('misc_charges.table.customer') }}</div>
                        <div class="mc-meta-value"><a href="{{ route('customers.show', $charge->customer) }}">{{ $charge->customer->name }}</a></div>
                        <div style="font-size:0.78rem;color:#94a3b8;">{{ $charge->customer->reference_code }} · {{ $charge->customer->meter_no }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mc-meta-label">{{ __('misc_charges.table.code') }}</div>
                        <div class="mc-meta-value" style="font-family:monospace;">{{ $charge->charge_code }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mc-meta-label">{{ __('misc_charges.table.type') }}</div>
                        <div class="mc-meta-value">{{ $charge->charge_type?->label() }}</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="mc-meta-label">{{ __('misc_charges.table.status') }}</div>
                        <div class="mc-meta-value">
                            <span class="mc-badge {{ $charge->voided_at ? 'mc-badge-voided' : ($charge->status === 'paid' ? 'mc-badge-paid' : ($charge->status === 'cancelled' ? 'mc-badge-cancelled' : 'mc-badge-pending')) }}">
                                @if($charge->voided_at)
                                    {{ __('misc_charges.status.voided') }}
                                @else
                                    {{ __('misc_charges.status.' . $charge->status) }}
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="mc-meta-label">{{ __('misc_charges.table.amount') }}</div>
                        <div class="mc-meta-value" style="font-size:1.1rem;font-weight:700;">{{ number_format($charge->amount, 2) }} ETB</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mc-meta-label">{{ __('misc_charges.show.issued_by') }}</div>
                        <div class="mc-meta-value">{{ $charge->chargedBy?->name ?? '—' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="mc-meta-label">{{ __('misc_charges.show.issued_at') }}</div>
                        <div class="mc-meta-value">{{ $charge->created_at->format('Y-m-d H:i') }}</div>
                    </div>
                    @if($charge->paid_at)
                    <div class="col-6 col-md-3">
                        <div class="mc-meta-label">{{ __('misc_charges.show.paid_at') }}</div>
                        <div class="mc-meta-value">{{ $charge->paid_at->format('Y-m-d H:i') }}</div>
                    </div>
                    @endif
                    @if($charge->description)
                    <div class="col-12">
                        <div class="mc-meta-label">{{ __('misc_charges.table.description') }}</div>
                        <div class="mc-meta-value">{{ $charge->description }}</div>
                    </div>
                    @endif
                </div>
            </div>

            @if($charge->payment)
            <!-- Linked Payment -->
            <div class="mc-section-header">
                <span class="mc-section-label"><i class="bi bi-credit-card me-1"></i>{{ __('misc_charges.show.payment') }}</span>
            </div>
            <div class="mc-info-grid">
                <div class="mc-info-item">
                    <span class="mc-info-label">{{ __('payments.table.receipt') }}</span>
                    <span class="mc-info-val" style="font-family:monospace;">{{ $charge->payment->receipt_number ?? '—' }}</span>
                </div>
                <div class="mc-info-item">
                    <span class="mc-info-label">{{ __('payments.table.txn_id') }}</span>
                    <span class="mc-info-val" style="font-family:monospace;font-size:0.82rem;">{{ $charge->payment->telebirr_txn_id ?? '—' }}</span>
                </div>
                <div class="mc-info-item">
                    <span class="mc-info-label">{{ __('payments.table.channel') }}</span>
                    <span class="mc-info-val">{{ $charge->payment->channel?->value ?? '—' }}</span>
                </div>
            </div>
            @endif

            @if($charge->isPending())
            <div class="mc-footer">
                <form method="POST" action="{{ route('misc-charges.pay', $charge) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('misc_charges.actions.pay_via_telebirr') }}</button>
                </form>
                <form method="POST" action="{{ route('misc-charges.void', $charge) }}" onsubmit="return confirm('{{ __('misc_charges.actions.void_confirm') }}')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('misc_charges.actions.void') }}</button>
                </form>
            </div>
            @endif

        </div>
    </div>
</div>

@endsection
