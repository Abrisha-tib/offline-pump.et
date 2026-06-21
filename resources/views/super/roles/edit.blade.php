@extends('layouts.app')

@section('title', 'Edit Role')
@section('page-title', 'Edit Role: ' . ucfirst($role->name))

@section('actions')
    <a href="{{ route('roles.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
@endsection

@section('content')
<form method="POST" action="{{ route('roles.update', $role) }}">
    @csrf
    @method('PUT')

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Role Details</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-medium">Role Name</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                               value="{{ old('name', $role->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input type="hidden" name="mfa_required" value="0">
                            <input class="form-check-input" type="checkbox" id="mfa_required" name="mfa_required" value="1"
                                   @if($role->mfa_required) checked @endif>
                            <label class="form-check-label fw-medium" for="mfa_required">
                                <i class="bi bi-shield-lock me-2"></i>Require MFA for this role
                            </label>
                        </div>
                        <div class="form-text text-muted">
                            Users with this role will be required to set up and use two-factor authentication.
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-key me-2"></i>Permissions</h5>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="checkAll()">Check All</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary ms-1" onclick="uncheckAll()">Uncheck All</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" id="permissionSearch" placeholder="Search permissions..." autocomplete="off">
                        </div>
                    </div>
                    <div class="row g-3" id="permissionGrid">
                        @foreach($permissions as $category => $perms)
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100" data-category="{{ $category }}">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" onchange="toggleCategory('{{ $category }}', this.checked)">
                                            <label class="form-check-label fw-bold text-uppercase small text-muted">{{ $category }}</label>
                                        </div>
                                        <button type="button" class="btn btn-link p-0 text-muted text-decoration-none" data-bs-toggle="collapse" data-bs-target="#perms-{{ $loop->index }}" aria-expanded="true">
                                            <i class="bi bi-chevron-up"></i>
                                        </button>
                                    </div>
                                    <div class="collapse show" id="perms-{{ $loop->index }}">
                                        <div class="vstack gap-2">
                                            @foreach($perms as $permission)
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox"
                                                           name="permissions[]"
                                                           value="{{ $permission->name }}"
                                                           id="perm_{{ $permission->id }}"
                                                           {{ in_array($permission->name, old('permissions', $rolePermissions), true) ? 'checked' : '' }}>
                                                    <label class="form-check-label small" for="perm_{{ $permission->id }}">
                                                        {{ str_replace('_', ' ', $permission->name) }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-people me-2"></i>Users with this Role</h5>
                </div>
                <div class="card-body p-0">
                    @if($usersWithRole->isNotEmpty())
                        <ul class="list-group list-group-flush">
                            @foreach($usersWithRole as $user)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-medium">{{ $user->name }}</div>
                                        <div class="small text-muted">{{ $user->email }}</div>
                                    </div>
                                    <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-link">Edit</a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-center py-4 text-muted small">No users assigned.</div>
                    @endif
                </div>
            </div>

            <div class="d-grid gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Save Changes
                </button>
            </div>
        </div>
    </div>
</form>

<script>
function checkAll() {
    document.querySelectorAll('input[name="permissions[]"]').forEach(cb => cb.checked = true);
    document.querySelectorAll('[data-category]').forEach(function(container) {
        var master = container.querySelector('input[type="checkbox"]:not([name="permissions[]"])');
        if (master) { master.checked = true; master.indeterminate = false; }
    });
}
function uncheckAll() {
    document.querySelectorAll('input[name="permissions[]"]').forEach(cb => cb.checked = false);
    document.querySelectorAll('[data-category]').forEach(function(container) {
        var master = container.querySelector('input[type="checkbox"]:not([name="permissions[]"])');
        if (master) { master.checked = false; master.indeterminate = false; }
    });
}
function toggleCategory(category, checked) {
    var container = document.querySelector('[data-category="' + category + '"]');
    if (container) {
        container.querySelectorAll('input[name="permissions[]"]').forEach(function(cb) { cb.checked = checked; });
    }
}

document.addEventListener('turbo:load', function() {
    document.querySelectorAll('[data-category]').forEach(function(container) {
        var checkboxes = container.querySelectorAll('input[name="permissions[]"]');
        var master = container.querySelector('input[type="checkbox"]:not([name="permissions[]"])');
        if (!master || checkboxes.length === 0) return;

        function updateMaster() {
            var checked = Array.from(checkboxes).filter(function(cb) { return cb.checked; }).length;
            master.checked = checked === checkboxes.length;
            master.indeterminate = checked > 0 && checked < checkboxes.length;
        }

        checkboxes.forEach(function(cb) { cb.addEventListener('change', updateMaster); });
        updateMaster();

        var collapseEl = container.querySelector('.collapse');
        if (collapseEl) {
            collapseEl.addEventListener('show.bs.collapse', function() {
                var btn = container.querySelector('[data-bs-toggle="collapse"]');
                if (btn) { btn.querySelector('i').classList.replace('bi-chevron-down', 'bi-chevron-up'); }
            });
            collapseEl.addEventListener('hide.bs.collapse', function() {
                var btn = container.querySelector('[data-bs-toggle="collapse"]');
                if (btn) { btn.querySelector('i').classList.replace('bi-chevron-up', 'bi-chevron-down'); }
            });
        }
    });

    var searchInput = document.getElementById('permissionSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            var term = this.value.trim().toLowerCase();
            document.querySelectorAll('[data-category]').forEach(function(container) {
                var categoryLabel = container.querySelector('.form-check-label.fw-bold');
                var categoryText = categoryLabel ? categoryLabel.textContent.toLowerCase() : '';
                var permissionChecks = container.querySelectorAll('.form-check');
                var hasMatch = false;

                permissionChecks.forEach(function(check) {
                    var label = check.querySelector('label.form-check-label.small');
                    var labelText = label ? label.textContent.toLowerCase() : '';
                    if (!term || labelText.indexOf(term) !== -1 || categoryText.indexOf(term) !== -1) {
                        check.classList.remove('d-none');
                        hasMatch = true;
                    } else {
                        check.classList.add('d-none');
                    }
                });

                var col = container.closest('.col-md-6');
                if (col) {
                    if (hasMatch) {
                        col.classList.remove('d-none');
                        var collapseEl = container.querySelector('.collapse');
                        if (collapseEl && term) {
                            var bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapseEl);
                            bsCollapse.show();
                        }
                    } else {
                        col.classList.add('d-none');
                    }
                }
            });
        });
    }
});
</script>
@endsection
