<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('customers.qr.bulk_print_title', ['from' => $from, 'to' => $to]) }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
            color: #212529;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            max-width: 900px;
            margin: 0 auto 20px;
            padding: 16px 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .toolbar h1 {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
        }

        .toolbar .actions {
            display: flex;
            gap: 8px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            font-size: 0.9rem;
            font-weight: 500;
            border-radius: 6px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s;
        }

        .btn-primary {
            background: #0d6efd;
            color: #fff;
            border-color: #0d6efd;
        }

        .btn-primary:hover {
            background: #0b5ed7;
        }

        .btn-outline {
            background: #fff;
            color: #495057;
            border-color: #dee2e6;
        }

        .btn-outline:hover {
            background: #f8f9fa;
        }

        .qr-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 20px;
            max-width: 900px;
            margin: 0 auto;
        }

        .qr-card {
            background: #fff;
            border: 2px dashed #ccc;
            border-radius: 12px;
            padding: 24px 20px;
            text-align: center;
            break-inside: avoid;
            page-break-inside: avoid;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .qr-card img {
            width: 200px;
            height: 200px;
            image-rendering: pixelated;
            display: block;
        }

        .qr-card .name {
            font-size: 1rem;
            font-weight: 700;
            color: #212529;
            margin-top: 12px;
            word-break: break-word;
        }

        .qr-card .meta {
            font-size: 0.78rem;
            color: #555;
            line-height: 1.4;
        }

        .qr-card .caption {
            font-size: 0.8rem;
            font-weight: 600;
            color: #666;
            line-height: 1.4;
            max-width: 250px;
            margin: 8px 0 0 0;
            text-align: center;
        }

        @media print {
            @page {
                size: A4;
                margin: 8mm;
            }

            body {
                background: #fff;
                padding: 0;
                margin: 0;
            }

            .toolbar {
                display: none !important;
            }

            .qr-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 2.5mm;
                max-width: none;
                margin: 0;
            }

            .qr-card {
                background: #fff;
                border: 1.5px dashed #888;
                border-radius: 5px;
                padding: 1.5mm 2mm;
                height: 68mm;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 0.8mm;
                page-break-inside: avoid;
                break-inside: avoid;
                overflow: hidden;
            }

            .qr-card img {
                width: 38mm;
                height: 38mm;
                image-rendering: pixelated;
                display: block;
            }

            .qr-card .name {
                font-size: 10pt;
                font-weight: 700;
                color: #000;
                margin: 3mm 0 0 0;
                line-height: 1.25;
                max-width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .qr-card .meta {
                font-size: 8.5pt;
                color: #333;
                line-height: 1.3;
                max-width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .qr-card .caption {
                font-size: 8pt;
                font-weight: 600;
                color: #555;
                line-height: 1.3;
                max-width: 100%;
                margin: 2mm 0 0 0;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <h1>{{ __('customers.qr.bulk_print_title', ['from' => $from, 'to' => $to]) }}</h1>
        <div class="actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                    <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5z"/>
                </svg>
                {{ __('customers.qr.print') }}
            </button>
            <a href="{{ url()->previous() }}" class="btn btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
                </svg>
                {{ __('customers.details.back') }}
            </a>
        </div>
    </div>

    <div class="qr-grid">
        @forelse($customers as $customer)
            <div class="qr-card">
                <img src="{{ $qrDataUris[$customer->id] }}" alt="{{ __('customers.qr.alt', ['name' => $customer->name]) }}">
                <div class="name">{{ $customer->name }}</div>
                <div class="meta">
                    {{ __('customers.details.reference') }}: {{ $customer->reference_code }}
                    @if($customer->meter_no)
                        &middot; {{ __('customers.form.meter_no') }}: {{ $customer->meter_no }}
                    @endif
                </div>
                <div class="caption">
                    {!! __('customers.qr.description') !!}
                </div>
            </div>
        @empty
            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #888;">
                {{ __('customers.search.no_results') }}
            </div>
        @endforelse
    </div>

    <script>
        (function () {
            const isPrint = new URLSearchParams(window.location.search).get('auto_print') === '1';
            if (isPrint) {
                window.addEventListener('load', function () {
                    setTimeout(function () { window.print(); }, 300);
                });
            }
        })();
    </script>
</body>
</html>
