@extends('layouts.app')

@section('title', __('payments.title'))
@section('page-title', __('payments.title'))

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
    .pm-badge { display:inline-flex; align-items:center; gap:0.25rem; padding:0.2rem 0.6rem; border-radius:4px; font-size:0.75rem; font-weight:600; }
    .pm-badge-success { background:#f0fdf4; color:#15803d; }
    .pm-badge-failed { background:#fee2e2; color:#b91c1c; }
    .pm-badge-initiated { background:#eff6ff; color:#1d4ed8; }
    .pm-badge-reversed { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .pm-badge-secondary { background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; }
    .al-paginate { display:flex; justify-content:space-between; align-items:center; padding:0.65rem 1.25rem; background:#fafbfc; border-top:1px solid #f1f5f9; font-size:0.82rem; }
    .al-index-footer { padding: 0.75rem 1.5rem; border-top: 1px solid #f1f5f9; background: #f8fafc; border-radius: 0 0 10px 10px; }
    .pm-action-btn {
        background: none; border: none; width: 32px; height: 32px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.9rem; cursor: pointer; transition: all 0.15s ease; color: #64748b;
        text-decoration: none;
    }
    .pm-action-btn:hover { background: #dbeafe; color: #1d4ed8; }
    @media (max-width:768px) {
        .al-filter-bar { gap:0.5rem; }
        .al-filter-group { width:calc(50% - 0.25rem); }
        .al-filter-group .form-control,
        .al-filter-group .form-select { width:100%; }
        .al-table tbody td { padding:0.5rem 0.75rem; font-size:0.85rem; }
        th:nth-child(1), td:nth-child(1), th:nth-child(3), td:nth-child(3), th:nth-child(7), td:nth-child(7) { display:none; }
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
    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapsePayments">
        <i class="bi bi-funnel me-1"></i>{{ __('payments.filters.filter') }}
    </button>
</div>

<form method="GET" action="{{ route('payments.index') }}" id="perPageForm">
    @foreach($filters as $key => $value)
        @if($value && !in_array($key, ['_token', '_method', 'page', 'per_page']))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <div class="al-card">
        <div class="al-card-header">
            <span class="al-card-title"><i class="bi bi-credit-card me-1"></i>{{ __('payments.title') }}</span>
        </div>
        <div class="collapse filter-collapse-mobile {{ !empty(array_filter($filters)) ? 'show' : '' }}" id="filterCollapsePayments">
            <div class="al-filter-bar">
                <div class="al-filter-group" style="flex:1;min-width:220px;">
                    <span class="al-filter-label">{{ __('payments.search.search') }}</span>
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('payments.search.placeholder') }}">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('payments.filters.status') }}</span>
                    <select name="status" class="form-select">
                        <option value="">{{ __('payments.filters.all') }}</option>
                        @foreach(['initiated', 'success', 'failed', 'reversed'] as $status)
                            <option value="{{ $status }}" @selected((string)($filters['status'] ?? '') === $status)>{{ __('payments.payment_status.' . $status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('payments.filters.channel') }}</span>
                    <select name="channel" class="form-select">
                        <option value="">{{ __('payments.filters.all') }}</option>
                        @foreach(['telebirr', 'ussd', 'cash', 'sms'] as $channel)
                            <option value="{{ $channel }}" @selected((string)($filters['channel'] ?? '') === $channel)>{{ __('payments.payment_channel.' . $channel) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('payments.filters.bill_id') }}</span>
                    <input type="number" name="bill_id" value="{{ $filters['bill_id'] ?? '' }}" class="form-control" placeholder="{{ __('payments.filters.bill_id_placeholder') }}">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('payments.filters.from') }}</span>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                </div>
                <div class="al-filter-group">
                    <span class="al-filter-label">{{ __('payments.filters.to') }}</span>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
                </div>
                <div style="padding-top:1.1rem;display:flex;gap:0.4rem;">
                    <button type="submit" class="al-apply-btn">{{ __('payments.filters.filter') }}</button>
                    <a href="{{ route('payments.index') }}" class="al-reset-btn">{{ __('payments.filters.reset') }}</a>
                </div>
            </div>
        </div>

        <div class="table-responsive">
        <table class="al-table">
            <thead>
                <tr>
                    <th>{{ __('payments.table.receipt') }}</th>
                    <th>{{ __('payments.table.customer') }}</th>
                    <th class="d-none d-md-table-cell">{{ __('payments.table.bill') }}</th>
                    <th>{{ __('payments.table.amount') }}</th>
                    <th>{{ __('payments.table.status') }}</th>
                    <th class="d-none d-md-table-cell">{{ __('payments.table.paid_at') }}</th>
                    <th class="d-none d-md-table-cell">{{ __('payments.table.channel') }}</th>
                    <th class="text-center" style="width:1%;">{{ __('payments.table.view') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                <tr data-href="{{ route('payments.show', $payment) }}" style="cursor:pointer;">
                    <td style="font-family:monospace;font-size:0.8rem;color:#64748b;">{{ $payment->receipt_number ?? '—' }}</td>
                    <td>
                        <div style="font-weight:600;font-size:0.875rem;">{{ $payment->customer->name ?? '' }}</div>
                    </td>
                    <td class="d-none d-md-table-cell" style="color:#94a3b8;font-size:0.82rem;">{{ $payment->bill?->billing_month?->format('Y-m') }}</td>
                    <td style="font-weight:600;">{{ number_format($payment->amount_paid, 2) }}</td>
                    <td>
                        @php $sval = $payment->status?->value ?? (string) $payment->status; @endphp
                        @if($sval === 'success')
                            <span class="pm-badge pm-badge-success">{{ __('payments.payment_status.' . $sval) }}</span>
                        @elseif($sval === 'failed')
                            <span class="pm-badge pm-badge-failed">{{ __('payments.payment_status.' . $sval) }}</span>
                        @elseif($sval === 'initiated')
                            <span class="pm-badge pm-badge-initiated">{{ __('payments.payment_status.' . $sval) }}</span>
                        @elseif($sval === 'reversed')
                            <span class="pm-badge pm-badge-reversed">{{ __('payments.payment_status.' . $sval) }}</span>
                        @else
                            <span class="pm-badge pm-badge-secondary">{{ $sval }}</span>
                        @endif
                    </td>
                    <td class="d-none d-md-table-cell" style="color:#94a3b8;font-size:0.82rem;">{{ optional($payment->paid_at)->format('Y-m-d H:i') }}</td>
                    <td class="d-none d-md-table-cell" style="color:#94a3b8;font-size:0.82rem;">{{ $payment->channel?->value ?? (string) $payment->channel }}</td>
                    <td class="text-center" style="white-space:nowrap;" onclick="event.stopPropagation()">
                        <a href="{{ route('payments.show', $payment) }}" class="pm-action-btn" title="{{ __('payments.actions.view') }}"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" style="text-align:center;padding:2rem;color:#94a3b8;">{{ __('payments.search.no_results') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="al-index-footer">
        {{ $payments->links('vendor.pagination.bootstrap-5-custom', ['perPage' => $perPage]) }}
    </div>
    </div>
</form>

<script>
// Row click-through
document.querySelectorAll('.al-table tbody tr[data-href]').forEach(tr => {
    tr.addEventListener('click', e => {
        if (e.target.closest('a') || e.target.closest('button')) return;
        window.location = tr.dataset.href;
    });
});
</script>
@endsection
