<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ __('payments.receipt.title') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 0; }
        .receipt { width: 100%; max-width: 600px; margin: 0 auto; padding: 24px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid #0f4c81; }
        .org-info { flex: 1; }
        .org-name { font-size: 16px; font-weight: 700; color: #0f4c81; margin-bottom: 2px; }
        .org-name-am { font-size: 13px; font-weight: 600; color: #1e293b; margin-bottom: 4px; }
        .org-meta { font-size: 9px; color: #64748b; line-height: 1.5; }
        .org-logo { width: 64px; height: 64px; object-fit: contain; }
        .receipt-title { text-align: center; margin: 16px 0; }
        .receipt-title h2 { font-size: 14px; font-weight: 700; color: #0f4c81; margin: 0; letter-spacing: 0.08em; text-transform: uppercase; }
        .receipt-number { text-align: center; font-size: 11px; color: #64748b; margin-top: 4px; }
        .grid { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .grid th, .grid td { border: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: top; }
        .grid th { background: #f8fafc; text-align: left; font-size: 9px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; width: 180px; }
        .grid td { font-size: 11px; color: #1e293b; }
        .grid .right { text-align: right; }
        .grid .highlight { background: #f0fdf4; font-weight: 700; color: #15803d; }
        .section-title { font-size: 10px; font-weight: 700; color: #0f4c81; text-transform: uppercase; letter-spacing: 0.06em; margin: 16px 0 6px 0; padding-bottom: 4px; border-bottom: 1px solid #e2e8f0; }
        .footer { margin-top: 24px; display: flex; justify-content: space-between; align-items: flex-end; }
        .stamp-area { width: 100px; height: 100px; border: 2px dashed #cbd5e1; border-radius: 8px; display: flex; align-items: center; justify-content: center; text-align: center; font-size: 9px; color: #94a3b8; }
        .stamp-area img { max-width: 90px; max-height: 90px; object-fit: contain; }
        .signature-area { text-align: center; }
        .signature-line { border-top: 1px solid #1e293b; width: 120px; margin: 0 auto 4px auto; padding-top: 2px; }
        .signature-label { font-size: 9px; color: #64748b; }
        .watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-30deg); font-size: 48px; color: rgba(15, 76, 129, 0.06); font-weight: 700; text-transform: uppercase; pointer-events: none; z-index: 0; }
        .paid-badge { display: inline-block; background: #dcfce7; color: #15803d; padding: 3px 10px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; }
        .print-date { text-align: right; font-size: 9px; color: #94a3b8; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="watermark">{{ __('payments.receipt.paid') }}</div>

        <!-- Header -->
        <div class="header">
            <div class="org-info">
                <div class="org-name">{{ $orgNameEn ?? __('payments.receipt.org_name') }}</div>
                @if($orgNameAm)
                <div class="org-name-am">{{ $orgNameAm }}</div>
                @endif
                <div class="org-meta">
                    @if($orgTin){{ __('payments.receipt.tin') }}: {{ $orgTin }}<br>@endif
                    @if($orgAddressEn){{ $orgAddressEn }}<br>@endif
                    @if($orgAddressAm){{ $orgAddressAm }}<br>@endif
                    @if($orgPhone){{ __('payments.receipt.phone') }}: {{ $orgPhone }}<br>@endif
                    @if($orgEmail){{ __('payments.receipt.email') }}: {{ $orgEmail }}@endif
                </div>
            </div>
            @if($logoPath)
            <img src="{{ $logoPath }}" class="org-logo" alt="Logo">
            @endif
        </div>

        <!-- Receipt Title -->
        <div class="receipt-title">
            <h2>{{ __('payments.receipt.title') }}</h2>
            <div class="receipt-number">#{{ $payment->receipt_number ?? $payment->id }}</div>
        </div>

        <!-- Payment Info -->
        <div class="section-title">{{ __('payments.receipt.payment_info') }}</div>
        <table class="grid">
            <tbody>
                <tr>
                    <th>{{ __('payments.receipt.status') }}</th>
                    <td><span class="paid-badge">{{ __('payments.payment_status.' . ($payment->status?->value ?? (string) $payment->status)) }}</span></td>
                </tr>
                <tr>
                    <th>{{ __('payments.receipt.channel') }}</th>
                    <td>{{ __('payments.payment_channel.' . ($payment->channel?->value ?? (string) $payment->channel)) }}</td>
                </tr>
                <tr>
                    <th>{{ __('payments.receipt.paid_at') }}</th>
                    <td>{{ optional($payment->paid_at)->format('Y-m-d H:i') }}</td>
                </tr>
                @if($payment->telebirr_txn_id)
                <tr>
                    <th>{{ __('payments.receipt.txn_id') }}</th>
                    <td style="font-family:monospace;font-size:10px;">{{ $payment->telebirr_txn_id }}</td>
                </tr>
                @endif
            </tbody>
        </table>

        <!-- Customer -->
        <div class="section-title">{{ __('payments.receipt.customer') }}</div>
        <table class="grid">
            <tbody>
                <tr>
                    <th>{{ __('payments.receipt.customer_name') }}</th>
                    <td>{{ $payment->customer?->name ?? '—' }}</td>
                </tr>
                <tr>
                    <th>{{ __('payments.receipt.reference') }}</th>
                    <td style="font-family:monospace;">{{ $payment->customer?->reference_code ?? '—' }}</td>
                </tr>
                <tr>
                    <th>{{ __('payments.receipt.meter_no') }}</th>
                    <td style="font-family:monospace;">{{ $payment->customer?->meter_no ?? '—' }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Bill -->
        <div class="section-title">{{ __('payments.receipt.bill') }}</div>
        <table class="grid">
            <tbody>
                <tr>
                    <th>{{ __('payments.receipt.billing_month') }}</th>
                    <td>{{ optional($payment->bill?->billing_month)->format('Y-m') }}</td>
                </tr>
                @if($payment->bill?->meterReading)
                <tr>
                    <th>{{ __('payments.receipt.consumption') }}</th>
                    <td>{{ number_format($payment->bill->meterReading->consumption, 2) }} m³</td>
                </tr>
                <tr>
                    <th>{{ __('bills.details.consumption_charge') }}</th>
                    <td class="right">{{ number_format($payment->bill->amount - $payment->bill->meterReading->meterRent(), 2) }} ETB</td>
                </tr>
                <tr>
                    <th>{{ __('bills.details.meter_rent') }}</th>
                    <td class="right">{{ number_format($payment->bill->meterReading->meterRent(), 2) }} ETB</td>
                </tr>
                @endif
                @if($payment->bill)
                <tr>
                    <th>{{ __('payments.receipt.penalty') }}</th>
                    <td class="right">{{ number_format((float) $payment->bill->penalty_amount, 2) }} ETB</td>
                </tr>
                <tr>
                    <th>{{ __('payments.receipt.amount_paid') }}</th>
                    <td class="right highlight">{{ number_format((float) $payment->amount_paid, 2) }} ETB</td>
                </tr>
                @else
                <tr>
                    <th>{{ __('payments.receipt.amount_paid') }}</th>
                    <td class="right highlight">{{ number_format((float) $payment->amount_paid, 2) }} ETB</td>
                </tr>
                @endif
            </tbody>
        </table>

        <!-- Footer -->
        <div class="footer">
            <div class="signature-area">
                <div class="signature-line"></div>
                <div class="signature-label">{{ __('payments.receipt.authorized_signature') }}</div>
            </div>
            @if($stampPath)
            <div class="stamp-area">
                <img src="{{ $stampPath }}" alt="Stamp">
            </div>
            @else
            <div class="stamp-area">{{ __('payments.receipt.stamp_area') }}</div>
            @endif
        </div>

        <div class="print-date">
            {{ __('payments.receipt.printed_at') }}: {{ now()->format('Y-m-d H:i') }}
        </div>
    </div>
</body>
</html>
