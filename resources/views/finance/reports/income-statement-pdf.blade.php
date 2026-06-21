<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ __('Income Statement') }}</title>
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
            border-bottom: 2px solid #16a34a;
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
        .section {
            margin: 15px 0;
            padding: 10px;
            background: #f9fafb;
            border-radius: 4px;
        }
        .section-title {
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
            color: #374151;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .line-item {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 11px;
        }
        .line-item.indent {
            padding-left: 20px;
        }
        .total-row {
            font-weight: bold;
            border-top: 1px solid #d1d5db;
            padding-top: 5px;
            margin-top: 5px;
        }
        .grand-total {
            font-weight: bold;
            font-size: 13px;
            border-top: 2px solid #16a34a;
            border-bottom: 2px solid #16a34a;
            padding: 8px 0;
            margin: 10px 0;
        }
        .positive { color: #16a34a; }
        .negative { color: #dc2626; }
        .footer {
            margin-top: 30px;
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
        <h1>{{ __('INCOME STATEMENT') }}</h1>
        <p><strong>{{ __('Period:') }}</strong> {{ $dateLabel }}</p>
        <p><strong>{{ __('Generated:') }}</strong> {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>

    <!-- Revenue Section -->
    <div class="section">
        <div class="section-title">{{ __('REVENUE') }}</div>
        @foreach($data['revenue']['items'] as $item)
            <div class="line-item indent">
                <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                <span>{{ number_format($item['balance'], 2) }}</span>
            </div>
        @endforeach
        <div class="line-item total-row positive">
            <span>{{ __('Total Revenue') }}</span>
            <span>{{ number_format($data['revenue']['total'], 2) }}</span>
        </div>
    </div>

    <!-- Cost of Goods Sold -->
    <div class="section">
        <div class="section-title">{{ __('COST OF GOODS SOLD') }}</div>
        @foreach($data['cost_of_goods_sold']['items'] as $item)
            <div class="line-item indent">
                <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                <span>{{ number_format($item['balance'], 2) }}</span>
            </div>
        @endforeach
        <div class="line-item total-row negative">
            <span>{{ __('Total COGS') }}</span>
            <span>{{ number_format($data['cost_of_goods_sold']['total'], 2) }}</span>
        </div>
    </div>

    <!-- Gross Profit -->
    <div class="line-item grand-total {{ $data['gross_profit'] >= 0 ? 'positive' : 'negative' }}">
        <span>{{ __('GROSS PROFIT') }}</span>
        <span>{{ number_format($data['gross_profit'], 2) }}</span>
    </div>

    <!-- Operating Expenses -->
    <div class="section">
        <div class="section-title">{{ __('OPERATING EXPENSES') }}</div>
        @foreach($data['operating_expenses']['items'] as $item)
            <div class="line-item indent">
                <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                <span>{{ number_format($item['balance'], 2) }}</span>
            </div>
        @endforeach
        <div class="line-item total-row negative">
            <span>{{ __('Total Operating Expenses') }}</span>
            <span>{{ number_format($data['operating_expenses']['total'], 2) }}</span>
        </div>
    </div>

    <!-- Operating Income -->
    <div class="line-item grand-total {{ $data['operating_income'] >= 0 ? 'positive' : 'negative' }}">
        <span>{{ __('OPERATING INCOME') }}</span>
        <span>{{ number_format($data['operating_income'], 2) }}</span>
    </div>

    <!-- Non-Operating Income -->
    @if($data['non_operating_income']['total'] > 0 || count($data['non_operating_income']['items']) > 0)
        <div class="section">
            <div class="section-title">{{ __('NON-OPERATING INCOME') }}</div>
            @foreach($data['non_operating_income']['items'] as $item)
                <div class="line-item indent">
                    <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                    <span>{{ number_format($item['balance'], 2) }}</span>
                </div>
            @endforeach
            @if($data['non_operating_income']['total'] > 0)
                <div class="line-item total-row positive">
                    <span>{{ __('Total Non-Operating Income') }}</span>
                    <span>{{ number_format($data['non_operating_income']['total'], 2) }}</span>
                </div>
            @endif
        </div>
    @endif

    <!-- Other Expenses -->
    @if($data['other_expenses']['total'] > 0 || count($data['other_expenses']['items']) > 0)
        <div class="section">
            <div class="section-title">{{ __('OTHER EXPENSES') }}</div>
            @foreach($data['other_expenses']['items'] as $item)
                <div class="line-item indent">
                    <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                    <span>{{ number_format($item['balance'], 2) }}</span>
                </div>
            @endforeach
            @if($data['other_expenses']['total'] > 0)
                <div class="line-item total-row negative">
                    <span>{{ __('Total Other Expenses') }}</span>
                    <span>{{ number_format($data['other_expenses']['total'], 2) }}</span>
                </div>
            @endif
        </div>
    @endif

    <!-- Net Income -->
    <div class="line-item grand-total {{ $data['net_income'] >= 0 ? 'positive' : 'negative' }}" style="background: #f0fdf4; padding: 10px; border-radius: 4px;">
        <span>{{ __('NET INCOME') }}</span>
        <span style="font-size: 14px;">{{ number_format($data['net_income'], 2) }}</span>
    </div>

    <div class="footer">
        <p>{{ __('PalabaPay Financial System') }} | {{ __('Page') }} 1</p>
    </div>
</body>
</html>
