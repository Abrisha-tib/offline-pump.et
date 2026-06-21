@extends('layouts.app')

@section('title', __('meter_readings.csv.title'))
@section('page-title', __('meter_readings.csv.title'))

@section('actions')
    <a href="{{ route('meter-readings.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('app.actions.back') }}</a>
@endsection

@section('content')
<style>
    .cu-form-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .cu-form-header { padding:0.75rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .cu-form-header-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#64748b; }
    .cu-form-body { padding:1.5rem; }
    .upload-area { border:2px dashed #cbd5e1; border-radius:10px; padding:2.5rem 1.5rem; text-align:center; transition:all 0.2s ease; cursor:pointer; background:#f8fafc; }
    .upload-area:hover, .upload-area.dragover { border-color:#0f4c81; background:#eff6ff; }
    .upload-area i { font-size:2.5rem; color:#94a3b8; margin-bottom:0.75rem; }
    .upload-area h6 { font-size:0.9rem; font-weight:600; color:#374151; margin-bottom:0.25rem; }
    .upload-area p { font-size:0.78rem; color:#94a3b8; }
    .import-stats { display:flex; gap:1.5rem; margin-bottom:1.25rem; flex-wrap:wrap; }
    .import-stat { display:flex; align-items:center; gap:0.5rem; }
    .import-stat-number { font-size:1.1rem; font-weight:700; }
    .import-stat-label { font-size:0.8rem; color:#64748b; }
    .import-stat.success .import-stat-number { color:#16a34a; }
    .import-stat.danger .import-stat-number { color:#dc2626; }
    .import-errors { border:1px solid #f1f5f9; border-radius:8px; overflow:hidden; margin-bottom:1.5rem; }
    .import-errors-header { padding:0.6rem 1rem; background:#f8fafc; border-bottom:1px solid #f1f5f9; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#64748b; }
    .import-errors-body { max-height:240px; overflow-y:auto; background:#fff; }
    .import-errors-body table { width:100%; border-collapse:collapse; }
    .import-errors-body th { padding:0.5rem 0.75rem; font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#94a3b8; background:#f8fafc; border-bottom:1px solid #f1f5f9; text-align:left; }
    .import-errors-body td { padding:0.5rem 0.75rem; font-size:0.82rem; border-bottom:1px solid #f1f5f9; color:#374151; }
    .import-errors-body tr:last-child td { border-bottom:none; }
    .import-errors-body .row-num { background:#f1f5f9; color:#64748b; font-size:0.72rem; font-weight:600; padding:0.15rem 0.5rem; border-radius:4px; }
    .cu-ref-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:0.5rem; font-size:0.78rem; color:#64748b; }
    .cu-ref-grid code { background:#f1f5f9; padding:0.1rem 0.35rem; border-radius:4px; font-size:0.75rem; }
    @media (max-width:767px) { .cu-form-body { padding:1rem; } .upload-area { padding:1.5rem 1rem; } .upload-area i { font-size:2rem; } }
</style>

<div class="row justify-content-center">
    <div class="col-lg-8">
        @if (session('import_results'))
            @php $results = session('import_results'); @endphp
            <div class="cu-form-card mb-4">
                <div class="cu-form-header">
                    <span class="cu-form-header-label">
                        @if ($results['failed'] === 0)
                            <i class="bi bi-check-circle me-1 text-success"></i>{{ __('meter_readings.csv.all_success') }}
                        @elseif ($results['imported'] === 0)
                            <i class="bi bi-x-circle me-1 text-danger"></i>{{ __('meter_readings.csv.all_failed') }}
                        @else
                            <i class="bi bi-exclamation-circle me-1 text-warning"></i>{{ __('meter_readings.csv.partial_success') }}
                        @endif
                    </span>
                </div>
                <div class="cu-form-body">
                    <div class="import-stats">
                        <div class="import-stat"><span class="import-stat-number">{{ $results['total'] }}</span><span class="import-stat-label">{{ __('meter_readings.csv.total_rows') }}</span></div>
                        <div class="import-stat success"><span class="import-stat-number">{{ $results['imported'] }}</span><span class="import-stat-label">{{ __('meter_readings.csv.imported_rows') }}</span></div>
                        <div class="import-stat {{ $results['failed'] > 0 ? 'danger' : 'success' }}"><span class="import-stat-number">{{ $results['failed'] }}</span><span class="import-stat-label">{{ __('meter_readings.csv.failed_rows') }}</span></div>
                    </div>

                    @if (!empty($results['errors']))
                        <div class="import-errors">
                            <div class="import-errors-header"><i class="bi bi-bug me-1"></i>{{ __('meter_readings.csv.error_details') }}</div>
                            <div class="import-errors-body">
                                <table>
                                    <thead><tr><th style="width:60px;">{{ __('meter_readings.csv.row') }}</th><th>{{ __('meter_readings.csv.error_message') }}</th></tr></thead>
                                    <tbody>
                                        @foreach ($results['errors'] as $error)
                                            @php preg_match('/Row (\d+):\s*(.+)/', $error, $matches); $rowNum = $matches[1] ?? '-'; $msg = $matches[2] ?? $error; @endphp
                                            <tr><td><span class="row-num">{{ $rowNum }}</span></td><td style="color:#dc2626;">{{ $msg }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <div class="d-flex gap-2 flex-wrap pt-2">
                        <a href="{{ route('meter-readings.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-text me-1"></i>{{ __('meter_readings.csv.view_readings') }}</a>
                        <a href="{{ route('meter-readings.csv.upload') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            @if ($results['imported'] === 0) {{ __('meter_readings.csv.try_again') }} @else {{ __('meter_readings.csv.reupload') }} @endif
                        </a>
                    </div>
                </div>
            </div>
        @endif

        @if (!session('import_results'))
        <div class="cu-form-card">
            <div class="cu-form-header">
                <span class="cu-form-header-label"><i class="bi bi-upload me-1"></i>{{ __('meter_readings.csv.upload_title') }}</span>
            </div>
            <div class="cu-form-body">
                <form method="POST" action="{{ route('meter-readings.csv.store') }}" enctype="multipart/form-data" id="csvForm">
                    @csrf
                    <p class="text-muted mb-3 d-none d-md-block" style="font-size:0.85rem;">{{ __('meter_readings.csv.upload_description') }} {{ __('Supported formats: CSV, XLSX, XLS') }}</p>

                    <div class="upload-area mb-3" id="uploadArea" role="button" tabindex="0" aria-label="Upload file area" aria-describedby="uploadHelp">
                        <input type="file" name="file" id="fileInput" accept=".csv,.xlsx,.xls" class="d-none" required aria-describedby="uploadHelp">
                        <i class="bi bi-cloud-upload" aria-hidden="true"></i>
                        <h6>{{ __('meter_readings.csv.drop_here') }}</h6>
                        <p class="mb-0">{{ __('meter_readings.csv.or_click') }}</p>
                        <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="browseBtn" aria-label="Browse files">{{ __('meter_readings.csv.browse') }}</button>
                        <div id="fileInfo" class="mt-2 text-success" style="display: none;" role="status" aria-live="polite">
                            <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                            <span id="fileName"></span>
                        </div>
                    </div>
                    <small id="uploadHelp" class="form-text text-muted">{{ __('Supported formats: CSV, XLSX, XLS') }}</small>

                    @if ($errors->any())
                        <div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#991b1b;margin-bottom:1rem;"><i class="bi bi-exclamation-triangle-fill mt-1"></i><ul class="mb-0" style="padding-left:1.2rem;">@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul></div>
                    @endif
                    @if (session('success'))
                        <div style="display:flex;align-items:center;gap:0.6rem;background:#dcfce7;border:1px solid #bbf7d0;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#166534;margin-bottom:1rem;"><i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div></div>
                    @endif
                    @if (session('error'))
                        <div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#991b1b;margin-bottom:1rem;"><i class="bi bi-exclamation-triangle-fill mt-1"></i><div>{{ session('error') }}</div></div>
                    @endif

                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:8px;padding:1rem;margin-bottom:1.25rem;">
                        <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#64748b;margin-bottom:0.5rem;"><i class="bi bi-info-circle me-1"></i>{{ __('meter_readings.csv.reference_guide') }}</div>
                        <div class="cu-ref-grid">
                            <div><span style="font-weight:600;font-size:0.8rem;color:#374151;">{{ __('meter_readings.csv.required_columns') }}</span><div class="d-flex flex-wrap gap-2 mt-1"><span><code>{{ __('customers.table.name') }}</code></span><span><code>{{ __('meter_readings.table.current_reading') }}</code></span></div></div>
                            <div><span style="font-weight:600;font-size:0.8rem;color:#374151;">{{ __('meter_readings.csv.optional_columns') }}</span><div class="d-flex flex-wrap gap-2 mt-1"><span><code>{{ __('meter_readings.table.reading_date') }}</code></span><span><code>{{ __('meter_readings.table.notes') }}</code></span></div></div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                            <span class="btn-text"><i class="bi bi-upload me-1"></i>{{ __('meter_readings.csv.submit') }}</span>
                            <span class="btn-loading d-none"><span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>{{ __('meter_readings.csv.uploading') }}</span>
                        </button>
                        <a href="{{ route('meter-readings.csv.sample') }}" class="btn btn-outline-info btn-sm">
                            <i class="bi bi-download me-1"></i>{{ __('meter_readings.csv.download_sample') }}
                        </a>
                        <a href="{{ route('meter-readings.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1"></i>{{ __('app.actions.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>

<script>
    (function() {
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const browseBtn = document.getElementById('browseBtn');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const submitBtn = document.getElementById('submitBtn');
        const csvForm = document.getElementById('csvForm');
        
        if (!uploadArea || !fileInput) return;

        browseBtn.addEventListener('click', () => fileInput.click());

        uploadArea.addEventListener('click', (e) => {
            if (e.target !== browseBtn) fileInput.click();
        });

        // Keyboard navigation for accessibility
        uploadArea.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput.click();
            }
        });

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                handleFileSelect();
            }
        });

        fileInput.addEventListener('change', handleFileSelect);

        function handleFileSelect() {
            if (fileInput.files.length) {
                fileName.textContent = fileInput.files[0].name;
                fileInfo.style.display = 'block';
                submitBtn.disabled = false;
            }
        }

        // Enterprise-grade form submission with debounce and retry logic
        if (csvForm) {
            window.formHandler.init(csvForm, {
                debounceMs: 500,
                loadingText: 'Uploading...',
                successMessage: 'Meter readings imported successfully'
            });
        }
    })();
</script>
@endsection
