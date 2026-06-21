<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ __('Balance Sheet') }}</title>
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
            border-bottom: 2px solid #7c3aed;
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
        .balanced { color: #16a34a; }
        .unbalanced { color: #dc2626; }
        .two-column {
            display: flex;
            gap: 20px;
        }
        .column {
            flex: 1;
        }
        .section {
            margin: 10px 0;
            padding: 10px;
            background: #f9fafb;
            border-radius: 4px;
        }
        .section-title {
            font-weight: bold;
            font-size: 12px;
            text-transform: uppercase;
            color: #374151;
            border-bottom: 2px solid #7c3aed;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .subsection-title {
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            color: #6b7280;
            margin-top: 8px;
            margin-bottom: 4px;
        }
        .line-item {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
            font-size: 11px;
        }
        .line-item.indent {
            padding-left: 15px;
        }
        .total-row {
            font-weight: bold;
            border-top: 1px solid #d1d5db;
            padding-top: 5px;
            margin-top: 5px;
        }
        .grand-total {
            font-weight: bold;
            font-size: 12px;
            border-top: 2px solid #7c3aed;
            border-bottom: 2px solid #7c3aed;
            padding: 8px 0;
            margin: 10px 0;
            background: #f3f4f6;
        }
        .footer {
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
            font-size: 10px;
            color: #6b7280;
            text-align: center;
        }
        .status-box {
            text-align: center;
            padding: 8px;
            margin-top: 15px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 11px;
        }
        .status-box.balanced {
            background: #dcfce7;
            border: 1px solid #16a34a;
        }
        .status-box.unbalanced {
            background: #fee2e2;
            border: 1px solid #dc2626;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ __('BALANCE SHEET') }}</h1>
        <p><strong>{{ $dateLabel }}</strong></p>
        <p><strong>{{ __('Generated:') }}</strong> {{ now()->format('Y-m-d H:i:s') }}</p>
        @if($data['balanced'])
            <p class="balanced">✓ {{ __('BALANCED') }}</p>
        @else
            <p class="unbalanced">✗ {{ __('UNBALANCED') }}</p>
        @endif
    </div>

    <div class="two-column">
        <!-- ASSETS COLUMN -->
        <div class="column">
            <div class="section-title" style="color: #2563eb; border-color: #2563eb;">{{ __('ASSETS') }}</div>

            <div class="section">
                <div class="subsection-title">{{ __('Current Assets') }}</div>
                @foreach($data['assets']['current']['items'] as $item)
                    <div class="line-item indent">
                        <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                        <span>{{ number_format($item['balance'], 2) }}</span>
                    </div>
                @endforeach
                <div class="line-item total-row">
                    <span>{{ __('Total Current Assets') }}</span>
                    <span>{{ number_format($data['assets']['current']['total'], 2) }}</span>
                </div>
            </div>

            @if(count($data['assets']['fixed']['items']) > 0)
                <div class="section">
                    <div class="subsection-title">{{ __('Fixed Assets') }}</div>
                    @foreach($data['assets']['fixed']['items'] as $item)
                        <div class="line-item indent">
                            <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                            <span>{{ number_format($item['balance'], 2) }}</span>
                        </div>
                    @endforeach
                    <div class="line-item total-row">
                        <span>{{ __('Total Fixed Assets') }}</span>
                        <span>{{ number_format($data['assets']['fixed']['total'], 2) }}</span>
                    </div>
                </div>
            @endif

            @if(count($data['assets']['contra']['items']) > 0)
                <div class="section">
                    <div class="subsection-title">{{ __('Less: Accumulated Depreciation') }}</div>
                    @foreach($data['assets']['contra']['items'] as $item)
                        <div class="line-item indent">
                            <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                            <span style="color: #dc2626;">({{ number_format(abs($item['balance']), 2) }})</span>
                        </div>
                    @endforeach
                    <div class="line-item total-row" style="color: #dc2626;">
                        <span>{{ __('Total Accumulated Depreciation') }}</span>
                        <span>({{ number_format(abs($data['assets']['contra']['total']), 2) }})</span>
                    </div>
                </div>
            @endif

            <div class="line-item grand-total" style="border-color: #2563eb; background: #eff6ff;">
                <span>{{ __('TOTAL ASSETS') }}</span>
                <span>{{ number_format($data['assets']['total'], 2) }}</span>
            </div>
        </div>

        <!-- LIABILITIES & EQUITY COLUMN -->
        <div class="column">
            <div class="section-title" style="color: #dc2626; border-color: #dc2626;">{{ __('LIABILITIES') }}</div>

            <div class="section">
                <div class="subsection-title">{{ __('Current Liabilities') }}</div>
                @foreach($data['liabilities']['current']['items'] as $item)
                    <div class="line-item indent">
                        <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                        <span>{{ number_format($item['balance'], 2) }}</span>
                    </div>
                @endforeach
                <div class="line-item total-row">
                    <span>{{ __('Total Current Liabilities') }}</span>
                    <span>{{ number_format($data['liabilities']['current']['total'], 2) }}</span>
                </div>
            </div>

            @if(count($data['liabilities']['long_term']['items']) > 0)
                <div class="section">
                    <div class="subsection-title">{{ __('Long-term Liabilities') }}</div>
                    @foreach($data['liabilities']['long_term']['items'] as $item)
                        <div class="line-item indent">
                            <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                            <span>{{ number_format($item['balance'], 2) }}</span>
                        </div>
                    @endforeach
                    <div class="line-item total-row">
                        <span>{{ __('Total Long-term Liabilities') }}</span>
                        <span>{{ number_format($data['liabilities']['long_term']['total'], 2) }}</span>
                    </div>
                </div>
            @endif

            <div class="line-item grand-total" style="border-color: #dc2626; background: #fef2f2;">
                <span>{{ __('TOTAL LIABILITIES') }}</span>
                <span>{{ number_format($data['liabilities']['total'], 2) }}</span>
            </div>

            <div class="section-title" style="color: #16a34a; border-color: #16a34a; margin-top: 20px;">{{ __('EQUITY') }}</div>

            <div class="section">
                @foreach($data['equity']['items'] as $item)
                    <div class="line-item indent">
                        <span>{{ $item['code'] }} - {{ $item['name'] }}</span>
                        <span>{{ number_format($item['balance'], 2) }}</span>
                    </div>
                @endforeach
                <div class="line-item total-row">
                    <span>{{ __('Total Equity') }}</span>
                    <span>{{ number_format($data['equity']['total'], 2) }}</span>
                </div>
            </div>

            <div class="line-item grand-total" style="border-color: #16a34a; background: #f0fdf4;">
                <span>{{ __('TOTAL EQUITY') }}</span>
                <span>{{ number_format($data['equity']['total'], 2) }}</span>
            </div>
        </div>
    </div>

    <div style="margin-top: 20px; padding: 15px; background: #faf5ff; border: 2px solid #7c3aed; border-radius: 4px;">
        <div class="line-item" style="font-size: 14px; font-weight: bold;">
            <span>{{ __('TOTAL LIABILITIES & EQUITY') }}</span>
            <span>{{ number_format($data['total_liabilities_and_equity'], 2) }}</span>
        </div>
    </div>

    <div class="status-box {{ $data['balanced'] ? 'balanced' : 'unbalanced' }}">
        @if($data['balanced'])
            ✓ {{ __('BALANCED: Assets = Liabilities + Equity') }}
        @else
            ✗ {{ __('UNBALANCED: Difference') }} {{ number_format(abs($data['assets']['total'] - $data['total_liabilities_and_equity']), 2) }}
        @endif
    </div>

    <div class="footer">
        <p>{{ __('PalabaPay Financial System') }} | {{ __('Page') }} 1</p>
    </div>
</body>
</html>
