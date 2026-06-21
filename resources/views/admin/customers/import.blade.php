@extends('layouts.app')

@section('title', __('customers.import.title'))
@section('page-title', __('customers.import.title'))

@section('actions')
    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('customers.import.back') }}</a>
@endsection

@section('content')
<style>
    .cu-form-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; }
    .cu-form-header { padding:0.75rem 1.5rem; background:#fafbfc; border-bottom:1px solid #f1f5f9; border-radius:10px 10px 0 0; }
    .cu-form-header-label { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.07em; color:#64748b; }
    .cu-form-body { padding:1.5rem; }
    .upload-area {
        border: 2px dashed #cbd5e1;
        border-radius: 10px;
        padding: 2.5rem 1.5rem;
        text-align: center;
        transition: all 0.2s ease;
        cursor: pointer;
        background:#f8fafc;
    }
    .upload-area:hover, .upload-area.dragover {
        border-color: #0f4c81;
        background-color: #eff6ff;
    }
    .upload-area i { font-size: 2.5rem; color: #94a3b8; margin-bottom: 0.75rem; }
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
    .cu-ref-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:0.5rem; font-size:0.78rem; color:#64748b; }
    .cu-ref-grid code { background:#f1f5f9; padding:0.1rem 0.35rem; border-radius:4px; font-size:0.75rem; }
    @media (max-width:767px) {
        .cu-form-body { padding:1rem; }
        .upload-area { padding:1.5rem 1rem; }
        .upload-area i { font-size:2rem; }
    }
</style>

<div class="row justify-content-center">
    <div class="col-lg-8">
                @if (session('import_results'))
                    @php $results = session('import_results'); @endphp
                    <div class="cu-form-card mb-4">
                        <div class="cu-form-header">
                            <span class="cu-form-header-label">
                                @if ($results['failed'] === 0)
                                    <i class="bi bi-check-circle me-1 text-success"></i>{{ __('customers.import.all_success') }}
                                @elseif ($results['imported'] === 0)
                                    <i class="bi bi-x-circle me-1 text-danger"></i>{{ __('customers.import.all_failed') }}
                                @else
                                    <i class="bi bi-exclamation-circle me-1 text-warning"></i>{{ __('customers.import.partial_success') }}
                                @endif
                            </span>
                        </div>
                        <div class="cu-form-body">
                            <div class="import-stats">
                                <div class="import-stat">
                                    <span class="import-stat-number">{{ $results['total'] }}</span>
                                    <span class="import-stat-label">{{ __('customers.import.total_rows') }}</span>
                                </div>
                                <div class="import-stat success">
                                    <span class="import-stat-number">{{ $results['imported'] }}</span>
                                    <span class="import-stat-label">{{ __('customers.import.imported_rows') }}</span>
                                </div>
                                <div class="import-stat {{ $results['failed'] > 0 ? 'danger' : 'success' }}">
                                    <span class="import-stat-number">{{ $results['failed'] }}</span>
                                    <span class="import-stat-label">{{ __('customers.import.failed_rows') }}</span>
                                </div>
                            </div>

                            @if (!empty($results['errors']))
                                <div class="import-errors">
                                    <div class="import-errors-header">
                                        <i class="bi bi-bug me-1"></i>{{ __('customers.import.error_details') }}
                                    </div>
                                    <div class="import-errors-body">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th style="width:60px;">{{ __('customers.import.row') }}</th>
                                                    <th>{{ __('customers.import.error_message') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($results['errors'] as $error)
                                                    @php
                                                        preg_match('/Row (\d+):\s*(.+)/', $error, $matches);
                                                        $rowNum = $matches[1] ?? '-';
                                                        $msg = $matches[2] ?? $error;
                                                    @endphp
                                                    <tr>
                                                        <td><span class="row-num">{{ $rowNum }}</span></td>
                                                        <td style="color:#dc2626;">{{ $msg }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            <div class="d-flex gap-2 flex-wrap pt-2">
                            <a href="{{ route('customers.index') }}" class="btn btn-primary btn-sm">
                                <i class="bi bi-people me-1"></i>{{ __('customers.import.view_customers') }}
                            </a>
                            <a href="{{ route('customers.import') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>
                                @if ($results['imported'] === 0)
                                    {{ __('customers.import.try_again') }}
                                @else
                                    {{ __('customers.import.reupload') }}
                                @endif
                            </a>
                        </div>
                        </div>
                    </div>
                @endif

                @if (!session('import_results'))
                <div class="cu-form-card">
                    <div class="cu-form-header">
                        <span class="cu-form-header-label"><i class="bi bi-upload me-1"></i>{{ __('customers.import.upload_title') }}</span>
                    </div>
                    <div class="cu-form-body">
                        <form method="POST" action="{{ route('customers.import.store') }}" enctype="multipart/form-data" id="importForm">
                            @csrf

                            <p class="text-muted mb-3 d-none d-md-block" style="font-size:0.85rem;">{{ __('customers.import.upload_description') }} {{ __('Supported formats: CSV, XLSX, XLS') }}</p>

                            @if ($errors->any())
                                <div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#991b1b;margin-bottom:1.25rem;">
                                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                                    <div style="flex:1;">
                                        @if ($errors->count() === 1)
                                            <div style="margin-top: 0.1rem;">{!! $errors->first() !!}</div>
                                        @else
                                            <ul class="mb-0" style="padding-left:1.2rem;">
                                                @foreach ($errors->all() as $error)
                                                    <li>{!! $error !!}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="upload-area mb-3" id="uploadArea" role="button" tabindex="0" aria-label="Upload file area" aria-describedby="uploadHelp">
                                <input type="file" name="file" id="fileInput" accept=".csv,.xlsx,.xls" class="d-none" required aria-describedby="uploadHelp">
                                <i class="bi bi-cloud-upload" aria-hidden="true"></i>
                                <h6>{{ __('customers.import.drop_here') }}</h6>
                                <p class="mb-0">{{ __('customers.import.or_click') }}</p>
                                <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="browseBtn" aria-label="Browse files">{{ __('customers.import.browse') }}</button>
                                <div id="fileInfo" class="mt-2 text-success" style="display: none;" role="status" aria-live="polite">
                                    <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                                    <span id="fileName"></span>
                                </div>
                            </div>
                            <small id="uploadHelp" class="form-text text-muted">{{ __('Supported formats: CSV, XLSX, XLS') }}</small>



                            @if (session('success'))
                                <div style="display:flex;align-items:center;gap:0.6rem;background:#dcfce7;border:1px solid #bbf7d0;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#166534;margin-bottom:1rem;">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <div>{{ session('success') }}</div>
                                </div>
                            @endif

                            @if (session('error'))
                                <div style="display:flex;align-items:flex-start;gap:0.6rem;background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#991b1b;margin-bottom:1rem;">
                                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                                    <div>{{ session('error') }}</div>
                                </div>
                            @endif

                            <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:8px;padding:1rem;margin-bottom:1.25rem;">
                                <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#64748b;margin-bottom:0.5rem;"><i class="bi bi-info-circle me-1"></i>{{ __('customers.import.reference_guide') }}</div>
                                <div class="cu-ref-grid">
                                    <div>
                                        <span style="font-weight:600;font-size:0.8rem;color:#374151;">{{ __('customers.import.meter_size_ids') }}</span>
                                        <div class="d-flex flex-wrap gap-2 mt-1">
                                            <span><code>1</code> = ½"</span>
                                            <span><code>2</code> = ¾"</span>
                                            <span><code>3</code> = 1"</span>
                                            <span><code>4</code> = 1½"</span>
                                            <span><code>5</code> = 2"</span>
                                            <span><code>6</code> = 3"</span>
                                            <span><code>7</code> = 4"</span>
                                        </div>
                                    </div>
                                    <div>
                                        <span style="font-weight:600;font-size:0.8rem;color:#374151;">{{ __('customers.import.customer_type_ids') }}</span>
                                        <div class="d-flex flex-wrap gap-2 mt-1">
                                            <span><code>1</code> = {{ __('customers.customer_type.personnel') }}</span>
                                            <span><code>2</code> = {{ __('customers.customer_type.company') }}</span>
                                            <span><code>3</code> = {{ __('customers.customer_type.government') }}</span>
                                            <span><code>4</code> = {{ __('customers.customer_type.industry') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Turnstile CAPTCHA --}}
                            <div class="mb-3">
                                <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-callback="turnstileImportCallback"></div>
                                <input type="hidden" name="cf-turnstile-response" id="cf-turnstile-response-import">
                                @error('captcha')
                                    <div class="text-danger mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex gap-2 flex-wrap">
                                <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                                    <span class="btn-text"><i class="bi bi-upload me-1"></i>{{ __('customers.import.import_button') }}</span>
                                    <span class="btn-loading d-none">
                                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                        {{ __('customers.import.importing') }}
                                    </span>
                                </button>
                                <a href="{{ route('customers.import.sample') }}" class="btn btn-outline-info btn-sm">
                                    <i class="bi bi-download me-1"></i>{{ __('customers.import.download_sample') }}
                                </a>
                                <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-lg me-1"></i>{{ __('customers.import.cancel') }}
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    // Turnstile callback for import form
    function turnstileImportCallback(token) {
        document.getElementById('cf-turnstile-response-import').value = token;
    }

    (function() {
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const browseBtn = document.getElementById('browseBtn');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const submitBtn = document.getElementById('submitBtn');
        const importForm = document.getElementById('importForm');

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
                const file = fileInput.files[0];
                fileName.textContent = file.name;
                fileInfo.style.display = 'block';
                submitBtn.disabled = false;
            }
        }

        // Enterprise-grade form submission with debounce and retry logic
        if (importForm) {
            const debouncedSubmit = window.utils.debounce(async function(e) {
                e.preventDefault();
                
                submitBtn.disabled = true;
                submitBtn.querySelector('.btn-text').classList.add('d-none');
                submitBtn.querySelector('.btn-loading').classList.remove('d-none');

                const formData = new FormData(importForm);
                
                try {
                    // Use enterprise HTTP client with automatic retry and 429 handling
                    const response = await window.http.upload(importForm.action, formData);
                    
                    // Handle successful response (redirect)
                    if (response.redirected) {
                        window.location.href = response.url;
                    } else {
                        // Fallback for non-redirected responses
                        window.location.reload();
                    }
                } catch (error) {
                    // Error already handled by HTTP client (toast notification shown)
                    submitBtn.disabled = false;
                    submitBtn.querySelector('.btn-text').classList.remove('d-none');
                    submitBtn.querySelector('.btn-loading').classList.add('d-none');
                }
            }, 500); // 500ms debounce to prevent rapid submissions

            importForm.addEventListener('submit', debouncedSubmit);
        }
    })();
</script>
@endsection
