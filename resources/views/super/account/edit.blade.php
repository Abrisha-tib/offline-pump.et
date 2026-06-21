@extends('layouts.app')

@section('title', 'My Account')
@section('page-title', 'My Account')

<style>
    .strength-meter { background: #e9ecef; height: 6px; border-radius: 999px; overflow: hidden; }
    .strength-meter-bar { height: 100%; width: 5%; transition: width 0.25s ease, background-color 0.25s ease; }
    .password-toggle-btn.btn-outline-secondary { color: #0f172a; transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease; }
    .password-toggle-btn.btn-outline-secondary:hover,
    .password-toggle-btn.btn-outline-secondary:focus,
    .password-toggle-btn.btn-outline-secondary:focus-visible,
    .password-toggle-btn.btn-outline-secondary:active,
    .password-toggle-btn.btn-outline-secondary.active,
    .password-toggle-btn.btn-outline-secondary:active:focus,
    .password-toggle-btn.btn-outline-secondary:active:hover,
    .password-toggle-btn.btn-outline-secondary.active:focus {
        background: var(--accent) !important;
        color: #fff !important;
        border-color: var(--accent) !important;
        box-shadow: none;
    }
</style>

@push('scripts')
<script>
    document.addEventListener('turbo:load', () => {
        const input = document.getElementById('super-new-password');
        if (!input) return;
        const strengthEl = document.getElementById('super-password-strength');
        const hintEl = document.getElementById('super-password-hint');
        const barEl = document.getElementById('super-password-bar');
        const toggles = [
            ['super-current-password', 'super-current-toggle'],
            ['super-new-password', 'super-new-toggle'],
            ['super-confirm-password', 'super-confirm-toggle'],
        ];

        toggles.forEach(([inputId, btnId]) => {
            const field = document.getElementById(inputId);
            const btn = document.getElementById(btnId);
            if (!field || !btn) return;
            btn.addEventListener('click', () => {
                const isPassword = field.type === 'password';
                field.type = isPassword ? 'text' : 'password';
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.classList.toggle('bi-eye', !isPassword);
                    icon.classList.toggle('bi-eye-slash', isPassword);
                }
                btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            });
        });

        const evaluate = (value) => {
            const tests = {
                length: value.length >= 12,
                upper: /[A-Z]/.test(value),
                lower: /[a-z]/.test(value),
                number: /[0-9]/.test(value),
                symbol: /[^A-Za-z0-9]/.test(value),
            };
            const passed = Object.values(tests).filter(Boolean).length;

            let label = 'Weak';
            let cls = 'bg-danger';
            let pct = 25;
            if (passed >= 4 && value.length >= 12) { label = 'Strong'; cls = 'bg-success'; pct = 100; }
            else if (passed >= 3 && value.length >= 10) { label = 'Medium'; cls = 'bg-warning text-dark'; pct = 60; }

            strengthEl.textContent = label;
            barEl.className = `strength-meter-bar ${cls}`;
            barEl.style.width = `${pct}%`;

            const missing = [];
            if (!tests.length) missing.push('12+ chars');
            if (!tests.upper) missing.push('upper');
            if (!tests.lower) missing.push('lower');
            if (!tests.number) missing.push('number');
            if (!tests.symbol) missing.push('symbol');
            hintEl.textContent = missing.length ? `Add: ${missing.join(', ')}` : 'Looks strong. Server still enforces strength.';
        };

        input.addEventListener('input', (e) => evaluate(e.target.value));
        evaluate(input.value || '');
    });
</script>
@endpush

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('super.account.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input name="email" type="email" class="form-control" value="{{ old('email', $user->email) }}" required autocomplete="email">
                        </div>

                        <hr>

                        <div class="fw-semibold mb-2">Change password (optional)</div>

                        <div class="mb-3">
                            <label class="form-label">Current password</label>
                            <div class="input-group">
                                <input name="current_password" id="super-current-password" type="password" class="form-control" autocomplete="current-password">
                                <button class="btn btn-outline-secondary password-toggle-btn" type="button" id="super-current-toggle" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                            <div class="form-text">Required only if you set a new password.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">New password</label>
                            <div class="input-group">
                                <input name="new_password" id="super-new-password" type="password" class="form-control" autocomplete="new-password">
                                <button class="btn btn-outline-secondary password-toggle-btn" type="button" id="super-new-toggle" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                            <div class="mt-2">
                                <div class="strength-meter">
                                    <div class="strength-meter-bar bg-secondary" id="super-password-bar"></div>
                                </div>
                                <div class="d-flex flex-column flex-sm-row justify-content-between gap-1 small text-muted mt-1">
                                    <span id="super-password-strength">Not started</span>
                                    <span id="super-password-hint">Start typing to check strength</span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirm new password</label>
                            <div class="input-group">
                                <input name="new_password_confirmation" id="super-confirm-password" type="password" class="form-control" autocomplete="new-password">
                                <button class="btn btn-outline-secondary password-toggle-btn" type="button" id="super-confirm-toggle" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <button class="btn btn-primary">Save changes</button>
                        <a href="{{ route('super.dashboard') }}" class="btn btn-outline-secondary">Back</a>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="fw-semibold">Security note</div>
                    <div class="text-muted small mt-1">
                        Changing your password will log out other devices.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
