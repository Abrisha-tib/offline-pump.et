<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; margin: 0 0 8px 0; }
        h2 { font-size: 14px; margin: 16px 0 6px 0; }
        .muted { color: #666; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid th, .grid td { border: 1px solid #ddd; padding: 6px; }
        .grid th { background: #f5f5f5; text-align: left; }
        .right { text-align: right; }
        .badge { display: inline-block; padding: 2px 6px; border: 1px solid #ddd; border-radius: 10px; font-size: 11px; }
        .row { width: 100%; }
        .row td { vertical-align: top; }
    </style>
</head>
<body>
    <h1>Report</h1>
    <div class="muted">
        Generated: {{ now()->format('Y-m-d H:i') }}
        @if(!empty($filters['from']) || !empty($filters['to']))
            | Range: {{ $filters['from'] ?? '—' }} to {{ $filters['to'] ?? '—' }}
        @endif
        @if(!empty($filters['customer_id']))
            | Customer ID: {{ $filters['customer_id'] }}
        @endif
        @if(!empty($filters['payment_status']))
            | Payment status: {{ $filters['payment_status'] }}
        @endif
        @if(!empty($filters['channel']))
            | Channel: {{ $filters['channel'] }}
        @endif
        @if(!empty($filters['bill_status']))
            | Bill status: {{ $filters['bill_status'] }}
        @endif
    </div>

    <h2>Summary</h2>
    <table class="grid">
        <thead>
        <tr>
            <th>Collections</th>
            <th>Bills Pending</th>
            <th>Bills Paid</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td class="right">{{ number_format($stats['collections'] ?? 0, 2) }}</td>
            <td class="right">{{ $stats['bills_pending'] ?? 0 }}</td>
            <td class="right">{{ $stats['bills_paid'] ?? 0 }}</td>
        </tr>
        </tbody>
    </table>

    <h2>Financial Summary (Ledger)</h2>
    <table class="grid">
        <thead>
        <tr>
            <th>Account</th>
            <th class="right">Debit</th>
            <th class="right">Credit</th>
            <th class="right">Net (Dr - Cr)</th>
        </tr>
        </thead>
        <tbody>
        @forelse($ledgerSummary as $row)
            <tr>
                <td>{{ $row->account }}</td>
                <td class="right">{{ number_format((float) $row->debit_total, 2) }}</td>
                <td class="right">{{ number_format((float) $row->credit_total, 2) }}</td>
                <td class="right">{{ number_format((float) $row->net, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">No ledger entries</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Collections Trend</h2>
    <table class="row">
        <tr>
            <td style="width: 50%; padding-right: 8px;">
                <div class="muted" style="margin-bottom: 4px;">Daily</div>
                <table class="grid">
                    <thead>
                    <tr><th>Date</th><th class="right">Total</th></tr>
                    </thead>
                    <tbody>
                    @forelse($collectionsDaily as $row)
                        <tr>
                            <td>{{ $row->day }}</td>
                            <td class="right">{{ number_format((float) $row->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="muted">No data</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </td>
            <td style="width: 50%; padding-left: 8px;">
                <div class="muted" style="margin-bottom: 4px;">Monthly</div>
                <table class="grid">
                    <thead>
                    <tr><th>Month</th><th class="right">Total</th></tr>
                    </thead>
                    <tbody>
                    @forelse($collectionsMonthly as $row)
                        <tr>
                            <td>{{ $row->month }}</td>
                            <td class="right">{{ number_format((float) $row->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="muted">No data</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <h2>Aging / Overdue Summary</h2>
    <table class="grid">
        <thead>
        <tr>
            <th>Current</th>
            <th>1–15 days</th>
            <th>16–30 days</th>
            <th>30+ days</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td class="right">{{ $aging['current'] ?? 0 }}</td>
            <td class="right">{{ $aging['1_15'] ?? 0 }}</td>
            <td class="right">{{ $aging['16_30'] ?? 0 }}</td>
            <td class="right">{{ $aging['over_30'] ?? 0 }}</td>
        </tr>
        </tbody>
    </table>

    <h2>Payments (top {{ count($payments) }})</h2>
    <table class="grid">
        <thead>
        <tr>
            <th>ID</th>
            <th>Customer</th>
            <th class="right">Amount</th>
            <th>Status</th>
            <th>Channel</th>
            <th>Paid At</th>
        </tr>
        </thead>
        <tbody>
        @forelse($payments as $p)
            <tr>
                <td>{{ $p->id }}</td>
                <td>{{ $p->customer?->name }}</td>
                <td class="right">{{ number_format((float) $p->amount_paid, 2) }}</td>
                <td>{{ $p->status?->value ?? (string) $p->status }}</td>
                <td>{{ $p->channel?->value ?? (string) $p->channel }}</td>
                <td>{{ optional($p->paid_at)->format('Y-m-d H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No payments</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Bills (top {{ count($bills) }})</h2>
    <table class="grid">
        <thead>
        <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Billing Month</th>
            <th class="right">Amount</th>
            <th class="right">Penalty</th>
            <th class="right">Total</th>
            <th>Status</th>
            <th>Due</th>
        </tr>
        </thead>
        <tbody>
        @forelse($bills as $b)
            <tr>
                <td>{{ $b->id }}</td>
                <td>{{ $b->customer?->name }}</td>
                <td>{{ optional($b->billing_month)->format('Y-m') }}</td>
                <td class="right">{{ number_format((float) $b->amount, 2) }}</td>
                <td class="right">{{ number_format((float) $b->penalty_amount, 2) }}</td>
                <td class="right">{{ number_format((float) $b->total_amount, 2) }}</td>
                <td>{{ $b->status?->value ?? (string) $b->status }}</td>
                <td>{{ optional($b->due_date)->format('Y-m-d') }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No bills</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
