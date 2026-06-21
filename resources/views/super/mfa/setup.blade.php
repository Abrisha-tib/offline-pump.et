@extends('layouts.app')

@section('title', 'MFA Setup')
@section('page-title', 'Set up MFA')

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="mb-3">
                <div class="fw-semibold">Scan QR in Google Authenticator / Microsoft Authenticator</div>
                <div class="text-muted small">If you can’t scan QR, use the secret key.</div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-center">
                    <img
                        src="{{ route('super.mfa.qr') }}"
                        alt="MFA QR"
                        width="240"
                        height="240"
                        style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 8px; background: #fff;"
                    />
                </div>
            </div>

            <div class="mb-3">
                <div class="text-muted small">QR URI</div>
                <div class="small"><code style="word-break: break-all;">{{ $qrUri }}</code></div>
            </div>

            <div class="mb-4">
                <div class="text-muted small mb-1">Manual entry secret</div>
                <div class="secret-copy-box d-flex align-items-center gap-2 p-2 rounded-3 border"
                     id="secretBox"
                     style="background:#f8fafc; cursor:pointer; user-select:none;"
                     onclick="copySecret()"
                     title="Click to copy">
                    {{-- Masked by default, revealed on copy --}}
                    <code id="secretText"
                          class="flex-grow-1 fw-semibold"
                          style="font-size:0.8rem; letter-spacing:0.12em; color:#0f4c81; word-break:break-all;">
                        {{ $secretMasked }}
                    </code>
                    <span id="copyIcon" class="text-secondary flex-shrink-0" style="font-size:0.95rem;">
                        <i class="bi bi-copy"></i>
                    </span>
                </div>
                <div id="copyFeedback" class="small mt-1" style="min-height:1.2em; color:#16a34a; display:none;">
                    <i class="bi bi-check-circle-fill me-1"></i>Copied to clipboard
                </div>
                <div class="small text-muted mt-1">
                    <i class="bi bi-info-circle me-1"></i>
                    Click to reveal and copy the full secret key
                </div>
            </div>

            <script>
                const fullSecret = @json($secret);
                let revealed = false;

                function copySecret() {
                    const box      = document.getElementById('secretBox');
                    const text     = document.getElementById('secretText');
                    const icon     = document.getElementById('copyIcon');
                    const feedback = document.getElementById('copyFeedback');

                    // Reveal on first click
                    if (! revealed) {
                        text.textContent = fullSecret;
                        revealed = true;
                    }

                    navigator.clipboard.writeText(fullSecret).then(() => {
                        // Success state
                        icon.innerHTML = '<i class="bi bi-check-lg text-success"></i>';
                        box.style.borderColor = '#16a34a';
                        box.style.background  = '#f0fdf4';
                        feedback.style.display = 'block';

                        setTimeout(() => {
                            icon.innerHTML = '<i class="bi bi-copy"></i>';
                            box.style.borderColor = '';
                            box.style.background  = '#f8fafc';
                            feedback.style.display = 'none';
                        }, 2500);
                    }).catch(() => {
                        // Fallback for browsers without clipboard API
                        const range = document.createRange();
                        range.selectNode(text);
                        window.getSelection().removeAllRanges();
                        window.getSelection().addRange(range);
                        document.execCommand('copy');
                        window.getSelection().removeAllRanges();

                        icon.innerHTML = '<i class="bi bi-check-lg text-success"></i>';
                        feedback.style.display = 'block';
                        setTimeout(() => {
                            icon.innerHTML = '<i class="bi bi-copy"></i>';
                            feedback.style.display = 'none';
                        }, 2500);
                    });
                }
            </script>

            <form method="POST" action="{{ route('super.mfa.confirm') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Enter 6-digit code</label>
                    <input name="code" class="form-control" autofocus required>
                </div>
                <button class="btn btn-primary">Confirm & Enable</button>
            </form>
        </div>
    </div>

@endsection
