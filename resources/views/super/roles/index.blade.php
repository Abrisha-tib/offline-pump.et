@extends('layouts.app')

@section('title', 'Roles & Permissions')
@section('page-title', 'Roles & Permissions')

@section('actions')
    <a href="{{ route('roles.create') }}" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New Role
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Role</th>
                            <th>Guard</th>
                            <th class="text-center">Permissions</th>
                            <th class="text-center">Users</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($roles as $role)
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-secondary">{{ ucfirst($role->name) }}</span>
                                        @if(in_array($role->name, ['super-admin', 'admin'], true))
                                            <span class="badge bg-warning text-dark">System</span>
                                        @endif
                                    </div>
                                </td>
                                <td><span class="text-muted small">{{ $role->guard_name }}</span></td>
                                <td class="text-center">
                                    <span class="badge bg-info">{{ $role->permissions_count }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-dark">{{ $role->users_count }}</span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @if(!in_array($role->name, ['super-admin', 'admin'], true))
                                        <form method="POST" action="{{ route('roles.destroy', $role) }}" class="d-inline" onsubmit="return confirm('Delete this role?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No roles found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
