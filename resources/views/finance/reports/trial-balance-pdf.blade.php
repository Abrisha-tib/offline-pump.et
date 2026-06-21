<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ __('Trial Balance') }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #1f2937;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #2563eb;
        }
        .header h1 {
            font-size: 20px;
            font-weight: bold;
            color: #1f2937;
            margin: 0 0 5px 0;
        }
        .header p {
            font-size: 11px;
            color: #6b7280;
            margin: 2px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th {
            background-color: #f3f4f6;
            border: 1px solid #d1d5db;
            padding: 8px;
            text-align: left;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            font-size: 11px;
        }
        .text-right {
            text-align: right;
        }
        .total-row {
            background-color: #f9fafb;
            font-weight: bold;
        }
        .balanced {
            color: #16a34a;
        }
        .unbalanced {
            color: #dc2626;
        }
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
            font-size: 10px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ __('TRIAL BALANCE') }}</h1>
        <p><strong>{{ __('Period:') }}</strong> {{ $dateLabel }}</p>
        <p><strong>{{ __('Generated:') }}</strong> {{ now()->format('Y-m-d H:i:s') }}</p>
        @if($data['summary']['balanced'])
            <p class="balanced">✓ {{ __('BALANCED') }}</p>
        @else
            <p class="unbalanced">✗ {{ __('UNBALANCED') }}</p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 12%;">{{ __('Code') }}</th>
                <th style="width: 35%;">{{ __('Account Name') }}</th>
                <th style="width: 18%;">{{ __('Category') }}</th>
                <th style="width: 15%;" class="text-right">{{ __('Debit') }}</th>
                <th style="width: 15%;" class="text-right">{{ __('Credit') }}</th>
                <th style="width: 15%;" class="text-right">{{ __('Balance') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data['accounts'] as $account)
                <tr>
                    <td>{{ $account['code'] }}</td>
                    <td>{{ $account['account_name'] }}</td>
                    <td>{{ ucfirst($account['category']) }}</td>
                    <td class="text-right">{{ $account['debit'] > 0 ? number_format($account['debit'], 2) : '' }}</td>
                    <td class="text-right">{{ $account['credit'] > 0 ? number_format($account['credit'], 2) : '' }}</td>
                    <td class="text-right {{ $account['balance'] >= 0 ? 'balanced' : 'unbalanced' }}">
                        {{ number_format($account['balance'], 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 20px;">
                        {{ __('No accounts with activity in this period') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="3" class="text-right">{{ __('TOTAL') }}</td>
                <td class="text-right">{{ number_format($data['summary']['total_debit'], 2) }}</td>
                <td class="text-right">{{ number_format($data['summary']['total_credit'], 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <p>{{ __('PalabaPay Financial System') }} | {{ __('Page') }} 1</p>
    </div>
</body>
</html>
