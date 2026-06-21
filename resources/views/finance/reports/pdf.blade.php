<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Financial Report</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h1 { font-size: 18px; margin: 0; }
        .header p { font-size: 11px; color: #666; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f5f5f5; font-weight: bold; }
        .text-right { text-align: right; }
        .total-row { font-weight: bold; background-color: #f9f9f9; }
        .status-success { color: #28a745; }
        .status-pending { color: #ffc107; }
        .status-failed { color: #dc3545; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Financial Report</h1>
        <p>Generated: {{ now()->format('F d, Y H:i:s') }}</p>
        @if($from)
        <p>Period: {{ $from->format('M d, Y') }} - {{ $to?->format('M d, Y') ?? now()->format('M d, Y') }}</p>
        @else
        <p>All Time</p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Customer</th>
                <th>Reference</th>
                <th class="text-right">Amount</th>
                <th>Status</th>
                <th>Channel</th>
                <th>Receipt #</th>
            </tr>
        </thead>
        <tbody>
            @foreach($payments as $payment)
            <tr>
                <td>{{ $payment->paid_at?->format('M d, Y H:i') ?? '-' }}</td>
                <td>{{ $payment->customer?->name ?? 'N/A' }}</td>
                <td>{{ $payment->customer?->reference_code ?? '-' }}</td>
                <td class="text-right">{{ number_format($payment->amount_paid, 2) }}</td>
                <td class="status-{{ $payment->status?->value ?? 'unknown' }}">{{ $payment->status?->value ?? 'unknown' }}</td>
                <td>{{ $payment->channel?->value ?? '-' }}</td>
                <td>{{ $payment->receipt_number ?? '-' }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3" class="text-right"><strong>Total:</strong></td>
                <td class="text-right"><strong>{{ number_format($total, 2) }}</strong></td>
                <td colspan="3"></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
