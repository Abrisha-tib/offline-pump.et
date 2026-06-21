@extends('layouts.app')

@section('title', 'Edit User')
@section('page-title', 'Edit User')

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('users.update', $user) }}">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Name</label>
                        <input name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="col-md-6" id="email-field">
                        <label class="form-label">Email</label>
                        <input name="email" type="email" class="form-control" value="{{ old('email', $user->email) }}">
                        <div class="form-text">Required for super admin users.</div>
                    </div>
                    <div class="col-md-6 d-none" id="username-field">
                        <label class="form-label">Username</label>
                        <input name="username" type="text" class="form-control" value="{{ old('username', $user->username) }}">
                        <div class="form-text">Required for tenant users.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">New Password (optional)</label>
                        <div class="position-relative">
                            <input name="password" type="password" id="password" class="form-control" style="padding-right: 2.75rem;">
                            <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted" id="togglePassword" style="text-decoration: none; padding: 0.5rem 0.75rem; z-index: 10;" tabindex="-1">
                                <i class="bi bi-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6" id="tenant-field">
                        <label class="form-label">Tenant (Biller)</label>
                        <select name="tenant_id" class="form-select" id="tenant-select">
                            <option value="">— None —</option>
                            @foreach($billers as $biller)
                                <option value="{{ $biller->id }}" {{ (string) old('tenant_id', $user->tenant_id) === (string) $biller->id ? 'selected' : '' }}>
                                    {{ $biller->name }} ({{ $biller->biller_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6" id="status-field">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status', $user->status) === 'active' ? 'selected' : '' }}>active</option>
                            <option value="inactive" {{ old('status', $user->status) === 'inactive' ? 'selected' : '' }}>inactive</option>
                        </select>
                    </div>
                    <div class="col-12" id="roles-field">
                        <label class="form-label">Roles</label>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach($roles as $role)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->name }}" id="role_{{ $role->id }}" {{ in_array($role->name, old('roles', $userRoles ?? [])) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="role_{{ $role->id }}">{{ $role->name }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button class="btn btn-primary">Save</button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('togglePassword').addEventListener('click', function() {
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.classList.remove('bi-eye');
            eyeIcon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            eyeIcon.classList.remove('bi-eye-slash');
            eyeIcon.classList.add('bi-eye');
        }
    });

    // Toggle email/username fields based on tenant selection
    document.getElementById('tenant-select').addEventListener('change', function() {
        const emailField = document.getElementById('email-field');
        const usernameField = document.getElementById('username-field');
        const emailInput = emailField.querySelector('input');
        const usernameInput = usernameField.querySelector('input');
        
        if (this.value === '') {
            // Super admin - show email, hide username
            emailField.classList.remove('d-none');
            usernameField.classList.add('d-none');
            emailInput.required = true;
            usernameInput.required = false;
            usernameInput.value = '';
        } else {
            // Tenant - show username, hide email
            emailField.classList.add('d-none');
            usernameField.classList.remove('d-none');
            emailInput.required = false;
            usernameInput.required = true;
            emailInput.value = '';
        }
    });

    // Hide tenant field when super-admin role is selected
    function checkSuperAdminRole() {
        const roleCheckboxes = document.querySelectorAll('input[name="roles[]"]');
        const tenantField = document.getElementById('tenant-field');
        const tenantSelect = document.getElementById('tenant-select');
        
        let isSuperAdmin = false;
        roleCheckboxes.forEach(checkbox => {
            if (checkbox.value === 'super-admin' && checkbox.checked) {
                isSuperAdmin = true;
            }
        });

        if (isSuperAdmin) {
            tenantField.classList.add('d-none');
            tenantSelect.value = '';
            tenantSelect.dispatchEvent(new Event('change'));
        } else {
            tenantField.classList.remove('d-none');
        }
    }

    // Add event listeners to role checkboxes
    document.querySelectorAll('input[name="roles[]"]').forEach(checkbox => {
        checkbox.addEventListener('change', checkSuperAdminRole);
    });

    // Hide status field if editing own account
    const isOwnAccount = {{ auth()->id() === $user->id ? 'true' : 'false' }};
    if (isOwnAccount) {
        document.getElementById('status-field').classList.add('d-none');
        document.getElementById('roles-field').classList.add('d-none');
    }

    // Initialize on page load
    checkSuperAdminRole();
    document.getElementById('tenant-select').dispatchEvent(new Event('change'));
</script>
@endpush
