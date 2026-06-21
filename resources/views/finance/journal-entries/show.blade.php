@extends('layouts.app')

@section('title', __('Journal Entry') . ' — ' . ($entry->reference ?: '#' . $entry->id))

@section('content')
<style>
    .je-show-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .je-show-meta {
        padding: 1.25rem 1.5rem;
        background: #fafbfc;
        border-bottom: 1px solid #f1f5f9;
        border-radius: 10px 10px 0 0;
    }
    .je-show-meta-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #94a3b8;
        margin-bottom: 0.2rem;
    }
    .je-show-meta-value {
        font-size: 0.925rem;
        font-weight: 500;
        color: #1e293b;
    }
    .je-show-lines-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
    }
    .je-show-lines-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #64748b;
    }
    .je-show-table { width: 100%; border-collapse: collapse; }
    .je-show-table th {
        padding: 0.6rem 1rem;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .je-show-table td {
        padding: 0.7rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #374151;
        vertical-align: middle;
    }
    .je-show-table tr:last-child td { border-bottom: none; }
    .je-show-table .totals-row td {
        padding: 0.8rem 1rem;
        font-weight: 600;
        border-top: 2px solid #e2e8f0;
        background: #f8fafc;
        color: #1e293b;
    }
    .je-show-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 1.5rem;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 0 0 10px 10px;
    }
    .account-code-badge {
        font-weight: 700;
        color: #0f4c81;
        font-variant-numeric: tabular-nums;
        font-size: 0.8rem;
    }
    .amount-cell {
        font-variant-numeric: tabular-nums;
        text-align: right;
    }
    @media (max-width: 767px) {
        .je-show-meta { padding: 1rem; }
        .je-show-lines-header { padding: 0.6rem 1rem; }
        .je-show-footer { flex-wrap: wrap; gap: 0.5rem; padding: 0.75rem 1rem; }
        .je-show-table th:nth-child(3),
        .je-show-table td:nth-child(3) { display: none; }
    }
</style>

<div class="row justify-content-center">
    <div class="col-12 col-xl-9">

        <div class="je-show-card">

            <!-- Meta -->
            <div class="je-show-meta">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="je-show-meta-label">{{ __('Date') }}</div>
                        <div class="je-show-meta-value">{{ \Carbon\Carbon::parse($entry->transaction_date)->format('M d, Y') }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="je-show-meta-label">{{ __('Reference No.') }}</div>
                        <div class="je-show-meta-value">{{ $entry->reference ?: '—' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="je-show-meta-label">{{ __('Status') }}</div>
                        <div class="je-show-meta-value">
                            @if($entry->is_balanced)
                                <span class="badge bg-success">{{ __('Balanced') }}</span>
                            @else
                                <span class="badge bg-danger">{{ __('Unbalanced') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="je-show-meta-label">{{ __('Created') }}</div>
                        <div class="je-show-meta-value">{{ \Carbon\Carbon::parse($entry->created_at)->format('M d, Y H:i') }}</div>
                    </div>
                    @if($entry->notes)
                    <div class="col-12">
                        <div class="je-show-meta-label">{{ __('Memo / Notes') }}</div>
                        <div class="je-show-meta-value">{{ $entry->notes }}</div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Lines -->
            <div class="je-show-lines-header">
                <span class="je-show-lines-label">{{ __('Journal Lines') }}</span>
                @php
                    $totalDebit  = collect($entry->entries)->sum('debit');
                    $totalCredit = collect($entry->entries)->sum('credit');
                @endphp
                <span class="fw-semibold" style="font-size:0.82rem; color:#16a34a;">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    {{ __('Total') }}: {{ number_format($totalDebit, 2) }}
                </span>
            </div>

            <div class="table-responsive">
                <table class="je-show-table">
                    <thead>
                        <tr>
                            <th style="width:28px;">#</th>
                            <th style="width:40%">{{ __('Account') }}</th>
                            <th style="width:24%">{{ __('Description') }}</th>
                            <th class="text-end" style="width:14%">{{ __('Debit') }}</th>
                            <th class="text-end" style="width:14%">{{ __('Credit') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($entry->entries as $i => $line)
                        <tr>
                            <td class="text-muted" style="font-size:0.75rem;">{{ $i + 1 }}</td>
                            <td>
                                <span class="account-code-badge">{{ $line['account_code'] }}</span>
                                <span class="ms-2 text-secondary" style="font-size:0.85rem;">{{ $line['account_name'] }}</span>
                            </td>
                            <td class="text-muted small">{{ $line['description'] ?: '—' }}</td>
                            <td class="amount-cell">
                                @if(($line['debit'] ?? 0) > 0)
                                    {{ number_format($line['debit'], 2) }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="amount-cell">
                                @if(($line['credit'] ?? 0) > 0)
                                    {{ number_format($line['credit'], 2) }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="totals-row">
                            <td colspan="3" class="text-end text-uppercase" style="font-size:0.72rem;letter-spacing:0.06em;color:#94a3b8;">{{ __('Total') }}</td>
                            <td class="amount-cell">{{ number_format($totalDebit, 2) }}</td>
                            <td class="amount-cell">{{ number_format($totalCredit, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Footer -->
            <div class="je-show-footer">
                <a href="{{ route('journal-entries.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Back to Journal Entries') }}
                </a>
                @if(\Carbon\Carbon::parse($entry->created_at)->isToday())
                <a href="{{ route('journal-entries.edit', $entry->id) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>{{ __('Edit Entry') }}
                </a>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
