<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('customers.export.button') }}</title>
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
        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: 500;
            white-space: nowrap;
        }
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-inactive { background: #fee2e2; color: #991b1b; }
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
        /* Print controls */
        .print-controls {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            z-index: 1000;
        }
        .print-controls button {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .print-controls .btn-print {
            background: #0f4c81;
            color: white;
        }
        .print-controls .btn-print:hover {
            background: #0d3d6b;
        }
        .print-controls .btn-cancel {
            background: #fff;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }
        .print-controls .btn-cancel:hover {
            border-color: #0f4c81;
            color: #0f4c81;
        }
        @media print {
            .print-controls {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="print-controls">
    <button type="button" class="btn-cancel" onclick="window.close()">
        <i class="bi bi-x-lg me-1"></i>{{ __('customers.modal.cancel') }}
    </button>
    <button type="button" class="btn-print" onclick="window.print()">
        <i class="bi bi-printer me-1"></i>{{ __('customers.qr.print') }}
    </button>
</div>

<htmlpageheader name="pdf-header">
    <div class="header-wrap">
        <table class="header-top">
            <tr>
                <td>
                    <div class="header-logo">
                        @if($billerSettings?->org_logo_path && file_exists(storage_path('app/public/' . $billerSettings->org_logo_path)))
                            <img src="data:image/png;base64,{{ base64_encode(file_get_contents(storage_path('app/public/' . $billerSettings->org_logo_path))) }}" alt="logo" width="28" height="28">
                        @elseif(file_exists(public_path('png-water.png')))
                            <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('png-water.png'))) }}" alt="logo" width="28" height="28">
                        @endif
                    </div>
                    <span class="org-name">
                        @if($billerSettings && app()->getLocale() === 'am' && $billerSettings->org_name_am)
                            {{ $billerSettings->org_name_am }}
                        @elseif($billerSettings && $billerSettings->org_name_en)
                            {{ $billerSettings->org_name_en }}
                        @else
                            {{ $biller?->name ?? config('app.name') }}
                        @endif
                    </span>
                    <h1 class="page-title">{{ __('customers.print_list.title') }}</h1>
                    <p class="page-subtitle">{{ __('customers.print_list.subtitle') }}</p>
                </td>
                <td style="width:220px; text-align:right;">
                    <p class="meta-row"><strong>{{ __('customers.print_list.rows') }}:</strong> {{ $from }} – {{ $to }}</p>
                    <p class="meta-label">{{ __('customers.print_list.generated') }}: {{ now()->format('M j, Y H:i') }}</p>
                </td>
            </tr>
        </table>
    </div>
</htmlpageheader>

<sethtmlpageheader name="pdf-header" value="on" show-this-page="1" />

<table class="data-table">
    <thead>
        <tr>
            <th class="text-center">{{ __('customers.table.number') }}</th>
            <th>{{ __('customers.table.reference') }}</th>
            <th>{{ __('customers.table.name') }}</th>
            <th>{{ __('customers.form.meter_no') }}</th>
            <th>{{ __('customers.form.phone') }}</th>
            <th>{{ __('customers.table.status') }}</th>
            <th>{{ __('customers.details.registered_at') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse($customers as $idx => $customer)
        <tr>
            <td class="text-center">{{ $from + $idx }}</td>
            <td>{{ $customer->reference_code }}</td>
            <td>{{ $customer->name }}</td>
            <td>{{ $customer->meter_no ?? '—' }}</td>
            <td>{{ $customer->phone ?? '—' }}</td>
            <td>
                <span class="badge badge-{{ $customer->status === 'active' ? 'active' : 'inactive' }}">
                    {{ __('customers.status.' . $customer->status) }}
                </span>
            </td>
            <td>{{ $customer->created_at?->format('M j, Y') ?? '—' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="text-center" style="color:#94a3b8; padding:20px 0;">{{ __('customers.print_list.no_results') }}</td>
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

</body>
</html>
