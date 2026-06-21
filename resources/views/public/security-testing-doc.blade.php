<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Testing Documentation - Palaba Water and Sewage Utility Management Software</title>
    <link rel="preload" as="image" href="{{ asset('pala_logo.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('pala_logo.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.min.js"></script>
    <style>
        .container.printable {
            max-width: 1400px;
        }
        .table td, .table th {
            word-break: break-word;
            white-space: normal;
        }
        .card { margin-bottom: 14px; }
        .card-body { padding: 12px 14px; }
        .alert { margin-bottom: 14px; padding: 12px 14px; }
        @media print {
            @page { margin: 10mm; }
            body { background: #fff; }
            .container.printable { max-width: 100% !important; width: 100% !important; padding-left: 10mm; padding-right: 10mm; }
            .table { font-size: 12px; }
            .table td, .table th { word-break: break-word; white-space: normal; }
            .table-responsive { overflow: visible !important; }
            .card, .alert { page-break-inside: auto; margin-bottom: 10px; }
            .card-body, .alert { padding: 10px 12px; }
        }
    </style>
    <script>
        document.addEventListener('turbo:load', function () {
            if (window.mermaid) {
                mermaid.initialize({ startOnLoad: true, securityLevel: 'strict' });
            }
        });
    </script>
</head>
<body class="bg-light">
<div class="container printable py-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="fw-bold">Palaba Water and Sewage Utility Management Software</div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('security.testing.doc.pdf', [], false) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                Download PDF
            </a>
            <img src="{{ asset('pala_logo.png') }}" alt="PUMP" style="height:32px;" />
        </div>
    </div>

    @include('partials.security-testing-doc')

    <div class="mt-3">
        <a href="/" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
</body>
</html>
