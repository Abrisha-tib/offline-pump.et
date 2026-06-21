<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('meter_readings.export.title') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'notosansethiopic', sans-serif;
            font-size: 9pt;
            line-height: 1.35;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        /* Header */
        .header-wrap {
            width: 100%;
            border-bottom: 2px solid #0f4c81;
            padding-bottom: 8px;
            margin-bottom: 6px;
        }
        .header-top {
            width: 100%;
            border-collapse: collapse;
        }
        .header-top td {
            vertical-align: middle;
            padding: 0;
            border: none;
        }
        .header-logo {
            width: 36px;
            height: 36px;
            background: #f1f5f9;
            border-radius: 6px;
            text-align: center;
            line-height: 36px;
            display: inline-block;
        }
        .header-logo img {
            width: 24px;
            height: 24px;
            vertical-align: middle;
        }
        .org-name {
            display: inline-block;
            margin: 0 0 0 8px;
            font-size: 7.5pt;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            vertical-align: middle;
        }
        .page-title {
            margin: 8px 0 2px 0;
            font-size: 16pt;
            font-weight: 700;
            color: #0f172a;
        }
        .page-subtitle {
            margin: 0;
            font-size: 9pt;
            color: #64748b;
        }
        .meta-box {
            text-align: right;
        }
        .meta-box .meta-row {
            margin: 0 0 3px 0;
            font-size: 9pt;
            color: #334155;
        }
        .meta-box .meta-row strong {
            color: #0f172a;
            font-weight: 600;
        }
        .meta-box .meta-label {
            margin: 0;
            font-size: 8pt;
            color: #94a3b8;
        }
        /* Data table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
        }
        .data-table thead {
            background: #f1f5f9;
        }
        .data-table th {
            padding: 5px 6px;
            font-weight: 600;
            font-size: 6pt;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            color: #475569;
            text-align: left;
            border-bottom: 2px solid #cbd5e1;
            white-space: nowrap;
        }
        .data-table td {
            padding: 4px 6px;
            font-size: 7.5pt;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .data-table tr:nth-child(even) td {
            background: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .nowrap { white-space: nowrap; }
        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: 500;
            white-space: nowrap;
        }
        .badge-pending { background: #fef9c3; color: #a16207; }
        .badge-flagged { background: #fee2e2; color: #dc2626; }
        .badge-approved { background: #dbeafe; color: #1d4ed8; }
        .badge-billed { background: #dcfce7; color: #166534; }
        /* Footer */
        .footer-wrap {
            width: 100%;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
            margin-top: 16px;
            font-size: 7.5pt;
            color: #94a3b8;
        }
        .footer-wrap td {
            padding: 0;
            border: none;
            vertical-align: top;
        }
        .footer-left { text-align: left; }
        .footer-right { text-align: right; }
    </style>
</head>
<body>

<htmlpageheader name="pdf-header">
    <div class="header-wrap">
        <table class="header-top">
            <tr>
                <td>
                    <div class="header-logo">
                        @if(file_exists(public_path('png-water.png')))
                            <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('png-water.png'))) }}" alt="logo" width="28" height="28">
                        @endif
                    </div>
                    <span class="org-name">{{ $biller?->name ?? config('app.name') }}</span>
                    <h1 class="page-title">{{ __('meter_readings.export.title') }}</h1>
                    <p class="page-subtitle">{{ __('meter_readings.export.subtitle') }}</p>
                </td>
                <td style="width:220px; text-align:right;">
                    <p class="meta-row"><strong>{{ __('meter_readings.export.total_rows') }}:</strong> {{ $readings->count() }}</p>
                    <p class="meta-label">{{ __('meter_readings.export.generated') }}: {{ now()->format('M j, Y H:i') }}</p>
                </td>
            </tr>
        </table>
    </div>
</htmlpageheader>

<sethtmlpageheader name="pdf-header" value="on" show-this-page="1" />

<table class="data-table">
    <thead>
        <tr>
            <th class="text-center">{{ __('meter_readings.table.number') }}</th>
            <th>{{ __('meter_readings.table.customer') }}</th>
            <th style="width:55px;">{{ __('meter_readings.table.meter_no') }}</th>
            <th class="text-right" style="width:38px;">{{ __('meter_readings.table.previous_reading') }}</th>
            <th class="text-right" style="width:38px;">{{ __('meter_readings.table.current_reading') }}</th>
            <th class="text-right" style="width:38px;">{{ __('meter_readings.table.consumption') }}</th>
            <th class="nowrap" style="width:52px;">{{ __('meter_readings.table.reading_date') }}</th>
            <th class="nowrap" style="width:40px;">{{ __('meter_readings.table.status') }}</th>
            <th>{{ __('meter_readings.table.reader') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse($readings as $index => $reading)
        <tr>
            <td class="text-center">{{ $index + 1 }}</td>
            <td>{{ $reading->customer->name ?? '—' }}</td>
            <td>{{ $reading->customer->meter_no ?? '—' }}</td>
            <td class="text-right">{{ $reading->previous_reading ?? 'N/A' }}</td>
            <td class="text-right">{{ $reading->current_reading }}</td>
            <td class="text-right">{{ $reading->consumption ?? 'N/A' }}</td>
            <td class="nowrap">{{ $reading->reading_date->format('M j, Y') }}</td>
            <td>
                @php $statusColor = match($reading->status) { 'pending' => 'badge-pending', 'flagged' => 'badge-flagged', 'approved' => 'badge-approved', 'billed' => 'badge-billed', default => 'badge-pending' }; @endphp
                <span class="badge {{ $statusColor }}">{{ __('meter_readings.status.' . $reading->status) }}</span>
            </td>
            <td>{{ $reading->reader->name ?? '—' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center" style="color:#94a3b8; padding:20px 0;">{{ __('meter_readings.table.no_results') }}</td>
        </tr>
        @endforelse
    </tbody>
</table>

<htmlpagefooter name="pdf-footer">
    <table class="footer-wrap">
        <tr>
            <td class="footer-left">{{ __('app.actions.powered_by') }} Palaba Technology and Softwares Solution PLC</td>
            <td class="footer-right">Contact: 0955886709 | 0915512709 | 0942588214</td>
        </tr>
    </table>
</htmlpagefooter>

<sethtmlpagefooter name="pdf-footer" value="on" />

</body>
</html>
