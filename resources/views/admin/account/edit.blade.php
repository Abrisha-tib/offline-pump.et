@extends('layouts.app')

@section('title', __('app.account.title'))
@section('page-title', __('app.account.title'))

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

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('account.update') }}">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label class="form-label">{{ __('app.labels.name') }}</label>
                            <input name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('app.language.title') }}</label>
                            <select name="locale" class="form-select">
                                <option value="en" @selected((auth()->user()->locale ?? 'en') === 'en')>🇬🇧 English</option>
                                <option value="am" @selected((auth()->user()->locale ?? 'en') === 'am')>🇪🇹 አማርኛ (Amharic)</option>
                            </select>
                            <div class="form-text">{{ app()->getLocale() === 'am' ? 'የእርስዎን ብጁ ቋንቋ ምርጫ ይምረጡ።' : 'Select your preferred language.' }}</div>
                        </div>

                        <hr>

                        <div class="fw-semibold mb-2">{{ __('app.account.change_password') }}</div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('app.account.current_password') }}</label>
                            <div class="input-group">
                                <input name="current_password" id="admin-current-password" type="password" class="form-control" autocomplete="current-password">
                                <button class="btn btn-outline-secondary password-toggle-btn" type="button" id="admin-current-toggle" aria-label="{{ __('app.actions.view') }}"><i class="bi bi-eye"></i></button>
                            </div>
                            <div class="form-text">{{ __('app.account.current_password_hint') }}</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('app.account.new_password') }}</label>
                            <div class="input-group">
                                <input name="new_password" id="admin-new-password" type="password" class="form-control" autocomplete="new-password">
                                <button class="btn btn-outline-secondary password-toggle-btn" type="button" id="admin-new-toggle" aria-label="{{ __('app.actions.view') }}"><i class="bi bi-eye"></i></button>
                            </div>
                            <div class="mt-2">
                                <div class="strength-meter">
                                    <div class="strength-meter-bar bg-secondary" id="admin-password-bar"></div>
                                </div>
                                <div class="d-flex flex-column flex-sm-row justify-content-between gap-1 small text-muted mt-1">
                                    <span id="admin-password-strength">{{ __('app.account.not_started') }}</span>
                                    <span id="admin-password-hint">{{ __('app.account.start_typing') }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('app.account.confirm_password') }}</label>
                            <div class="input-group">
                                <input name="new_password_confirmation" id="admin-confirm-password" type="password" class="form-control" autocomplete="new-password">
                                <button class="btn btn-outline-secondary password-toggle-btn" type="button" id="admin-confirm-toggle" aria-label="{{ __('app.actions.view') }}"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <button class="btn btn-primary">{{ __('app.account.save_changes') }}</button>
                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">{{ __('app.actions.back') }}</a>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="fw-semibold">{{ __('app.account.password_strength') }}</div>
                    <div class="text-muted small mt-1">
                        {{ __('app.account.password_strength_hint') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('turbo:load', () => {
        const input = document.getElementById('admin-new-password');
        if (!input) return;
        const strengthEl = document.getElementById('admin-password-strength');
        const hintEl = document.getElementById('admin-password-hint');
        const barEl = document.getElementById('admin-password-bar');
        const toggles = [
            ['admin-current-password', 'admin-current-toggle'],
            ['admin-new-password', 'admin-new-toggle'],
            ['admin-confirm-password', 'admin-confirm-toggle'],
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

        // Enterprise-grade form submission
        const accountForm = document.querySelector('form[action="{{ route('account.update') }}"]');
        if (accountForm) {
            window.formHandler.initAjax(accountForm, {
                debounceMs: 500,
                loadingText: 'Updating account...',
                successMessage: 'Account updated successfully'
            });
        }
    });
</script>
@endpush
