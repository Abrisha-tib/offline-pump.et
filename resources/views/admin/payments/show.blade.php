@extends('layouts.app')

@section('title', __('payments.show.title'))
@section('page-title', __('payments.show.title'))

@section('actions')
    <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('app.actions.back') }}</a>
@endsection

@section('content')
<style>
    .pm-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .pm-meta { padding:1.25rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .pm-meta-label { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#94a3b8; margin-bottom:0.2rem; }
    .pm-meta-value { font-size:0.925rem; font-weight:500; color:#1e293b; }
    .pm-meta-value a { color:#0f4c81; text-decoration:none; }
    .pm-meta-value a:hover { text-decoration:underline; }
    .pm-badge { display:inline-flex; align-items:center; gap:0.25rem; padding:0.2rem 0.6rem; border-radius:4px; font-size:0.75rem; font-weight:600; }
    .pm-badge-success { background:#f0fdf4; color:#15803d; }
    .pm-badge-failed { background:#fee2e2; color:#b91c1c; }
    .pm-badge-initiated { background:#eff6ff; color:#1d4ed8; }
    .pm-badge-reversed { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .pm-badge-secondary { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .pm-footer { display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 10px 10px; flex-wrap:wrap; gap:0.5rem; }
    @media (max-width:767px) {
        .pm-meta { padding:1rem; }
        .pm-meta-label { font-size:0.65rem; margin-bottom:0.1rem; }
        .pm-meta-value { font-size:0.875rem; }
        .pm-footer { padding:0.75rem 1rem; }
    }
</style>

@php
    $statusValue  = $payment->status?->value  ?? (string) $payment->status;
    $channelValue = $payment->channel?->value ?? (string) $payment->channel;
@endphp

<div class="row justify-content-center">
    <div class="col-12 col-xl-9">
        <div class="pm-card">

            <!-- Meta -->
            <div class="pm-meta">
                <div class="row g-2 g-md-3">
                    <div class="col-12 col-md-4">
                        <div class="pm-meta-label">{{ __('payments.table.customer') }}</div>
                        <div class="pm-meta-value">
                            @if($payment->customer)
                                <a href="{{ route('customers.show', $payment->customer) }}">{{ $payment->customer->name }}</a>
                            @else — @endif
                        </div>
                        @if($payment->customer)
                        <div style="font-size:0.78rem;color:#94a3b8;">{{ $payment->customer->reference_code }}</div>
                        @endif
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="pm-meta-label">{{ __('payments.table.status') }}</div>
                        <div class="pm-meta-value">
                            @if($statusValue === 'success')
                                <span class="pm-badge pm-badge-success">{{ __('payments.payment_status.' . $statusValue) }}</span>
                            @elseif($statusValue === 'failed')
                                <span class="pm-badge pm-badge-failed">{{ __('payments.payment_status.' . $statusValue) }}</span>
                            @elseif($statusValue === 'initiated')
                                <span class="pm-badge pm-badge-initiated">{{ __('payments.payment_status.' . $statusValue) }}</span>
                            @elseif($statusValue === 'reversed')
                                <span class="pm-badge pm-badge-reversed">{{ __('payments.payment_status.' . $statusValue) }}</span>
                            @else
                                <span class="pm-badge pm-badge-secondary">{{ $statusValue }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="pm-meta-label">{{ __('payments.table.channel') }}</div>
                        <div class="pm-meta-value">{{ __('payments.payment_channel.' . $channelValue) }}</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="pm-meta-label">{{ __('payments.table.amount') }}</div>
                        <div class="pm-meta-value" style="font-size:1.1rem;font-weight:700;">{{ number_format($payment->amount_paid, 2) }} ETB</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="pm-meta-label">{{ __('payments.table.receipt') }}</div>
                        <div class="pm-meta-value" style="font-family:monospace;">{{ $payment->receipt_number ?? '—' }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="pm-meta-label">{{ __('payments.table.paid_at') }}</div>
                        <div class="pm-meta-value">{{ optional($payment->paid_at)->format('Y-m-d H:i') ?? '—' }}</div>
                    </div>
                    @if($payment->telebirr_txn_id)
                    <div class="col-6 col-md-4">
                        <div class="pm-meta-label">{{ __('payments.table.txn_id') }}</div>
                        <div class="pm-meta-value" style="font-family:monospace;font-size:0.82rem;">{{ $payment->telebirr_txn_id }}</div>
                    </div>
                    @endif
                    @if($payment->bill)
                    <div class="col-6 col-md-4">
                        <div class="pm-meta-label">{{ __('payments.table.bill') }}</div>
                        <div class="pm-meta-value"><a href="{{ route('bills.show', $payment->bill) }}">{{ optional($payment->bill->billing_month)->format('Y-m') }}</a></div>
                    </div>
                    @endif
                    @if($payment->charge)
                    <div class="col-12 col-md-4">
                        <div class="pm-meta-label">{{ __('misc_charges.table.code') }}</div>
                        <div class="pm-meta-value" style="font-family:monospace;"><a href="{{ route('misc-charges.show', $payment->charge) }}">{{ $payment->charge->charge_code }}</a></div>
                        <div style="font-size:0.78rem;color:#94a3b8;">{{ $payment->charge->charge_type?->label() }}</div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Receipt -->
            @if($payment->receipt)
            <div style="padding:1rem 1.5rem; border-top:1px solid #f1f5f9; background:#f8fafc;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                    <div>
                        <div style="font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b;">{{ __('payments.receipt.title') }}</div>
                        <div style="font-size:0.82rem; color:#94a3b8;">{{ optional($payment->receipt->issued_at)->format('Y-m-d H:i') }}</div>
                    </div>
                    <a href="{{ route('receipts.show', $payment->receipt) }}" class="btn btn-outline-primary btn-sm" target="_blank">
                        <i class="bi bi-file-earmark-pdf me-1"></i>{{ __('payments.receipt.download') }}
                    </a>
                </div>
            </div>
            @endif

            <!-- Footer -->
            <div class="pm-footer"></div>

        </div>
    </div>
</div>
@endsection
