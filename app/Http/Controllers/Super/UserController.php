<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Biller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $filter = $request->get('filter', 'active');
        $search = $request->get('search');
        $role = $request->get('role');
        $status = $request->get('status');
        $biller = $request->get('biller');

        $query = User::query()
            ->with('biller', 'roles')
            ->when($filter === 'active', fn($q) => $q->whereNull('deleted_at'))
            ->when($filter === 'trashed', fn($q) => $q->onlyTrashed())
            ->when($filter === 'all', fn($q) => $q->withTrashed())
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($role, function($q) use ($role) {
                $q->whereHas('roles', function($query) use ($role) {
                    $query->where('name', $role);
                });
            })
            ->orderByDesc('id');

        // NOTE: name, email, username are encrypted via Eloquent Crypt mutators.
        // Raw SQL LIKE queries cannot match against ciphertext, so we filter
        // in PHP where decryption accessors run when a search term is present.
        if ($search) {
            $allUsers = $query->get();
            $needle = strtolower($search);
            $filtered = $allUsers->filter(function (User $u) use ($needle) {
                return str_contains(strtolower((string) $u->name), $needle)
                    || str_contains(strtolower((string) $u->email), $needle)
                    || str_contains(strtolower((string) $u->username), $needle);
            });

            $page = (int) $request->get('page', 1);
            $perPage = 20;
            $users = new \Illuminate\Pagination\LengthAwarePaginator(
                $filtered->forPage($page, $perPage)->values(),
                $filtered->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $users = $query->paginate(20)->withQueryString();
        }

        $billers = \App\Models\Biller::orderBy('name')->get();
        $roles = \Spatie\Permission\Models\Role::where('guard_name', 'web')->orderBy('name')->get();
        $statuses = User::distinct()->pluck('status')->filter()->sort()->values();

        return view('super.users.index', compact('users', 'filter', 'billers', 'roles', 'statuses'));
    }

    public function create(): View
    {
        $billers = Biller::query()->orderBy('name')->get();
        $roles = Role::query()->where('guard_name', 'web')->orderBy('name')->get();

        return view('super.users.create', compact('billers', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $isTenantUser = ! empty($request->input('tenant_id'));
        
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => $isTenantUser
                ? ['nullable', 'email', 'max:255', $this->uniqueEncryptedRule('email')]
                : ['required', 'email', 'max:255', $this->uniqueEncryptedRule('email')],
            'username' => $isTenantUser
                ? ['required', 'string', 'max:255', $this->uniqueEncryptedRule('username')]
                : ['nullable', 'string', 'max:255', $this->uniqueEncryptedRule('username')],
            'phone' => ['nullable', 'string', 'max:50', $this->uniqueEncryptedRule('phone')],
            'password' => ['required', 'string', 'min:8'],
            'tenant_id' => ['nullable', 'exists:billers,id'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $primaryRole = $this->inferPrimaryRole($data['roles'] ?? []);
        
        // Super admin users must have null tenant_id
        $tenantId = ($primaryRole === 'super-admin') ? null : ($data['tenant_id'] ?? null);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'username' => $data['username'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'status' => $data['status'] ?? 'active',
            'role' => $primaryRole,
            'tenant_id' => $tenantId,
        ]);

        $roles = $data['roles'] ?? [];
        if (! empty($roles)) {
            $user->syncRoles($roles);
        }

        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'user_created',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'new' => $this->safeUserSnapshot($user),
                'roles' => $user->roles->pluck('name')->values()->toArray(),
            ],
        ]);

        return redirect()->route('users.index')->with('status', 'User created');
    }

    public function edit(User $user): View
    {
        $billers = Biller::query()->orderBy('name')->get();
        $roles = Role::query()->where('guard_name', 'web')->orderBy('name')->get();
        $userRoles = $user->roles()->pluck('name')->toArray();

        return view('super.users.edit', compact('user', 'billers', 'roles', 'userRoles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $old = $this->safeUserSnapshot($user);
        $oldRoles = $user->roles()->pluck('name')->toArray();

        $isTenantUser = ! empty($request->input('tenant_id'));
        
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => $isTenantUser
                ? ['nullable', 'email', 'max:255', $this->uniqueEncryptedRule('email', $user->id)]
                : ['required', 'email', 'max:255', $this->uniqueEncryptedRule('email', $user->id)],
            'username' => $isTenantUser
                ? ['required', 'string', 'max:255', $this->uniqueEncryptedRule('username', $user->id)]
                : ['nullable', 'string', 'max:255', $this->uniqueEncryptedRule('username', $user->id)],
            'phone' => ['nullable', 'string', 'max:50', $this->uniqueEncryptedRule('phone', $user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'tenant_id' => ['nullable', 'exists:billers,id'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $primaryRole = $this->inferPrimaryRole($data['roles'] ?? []);
        
        // Super admin users must have null tenant_id
        $tenantId = ($primaryRole === 'super-admin') ? null : ($data['tenant_id'] ?? null);
        
        // Don't allow changing own status or roles
        $isOwnAccount = $request->user()?->id === $user->id;
        $status = $isOwnAccount ? $user->status : ($data['status'] ?? $user->status);

        $update = [
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'username' => $data['username'] ?? null,
            'phone' => $data['phone'] ?? null,
            'status' => $status,
            'role' => $isOwnAccount ? $user->role : $primaryRole,
            'tenant_id' => $tenantId,
        ];

        if (! empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }

        $user->update($update);

        // Don't allow changing own roles
        if (! $isOwnAccount) {
            $roles = $data['roles'] ?? [];
            $user->syncRoles($roles);
        }

        $new = $this->safeUserSnapshot($user->fresh());
        $newRoles = $user->roles()->pluck('name')->toArray();

        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'user_updated',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'old' => $old,
                'new' => $new,
                'old_roles' => $oldRoles,
                'new_roles' => $newRoles,
                'changed' => [
                    'tenant_id' => ($old['tenant_id'] ?? null) !== ($new['tenant_id'] ?? null),
                    'role' => ($old['role'] ?? null) !== ($new['role'] ?? null),
                    'roles' => $oldRoles !== $newRoles,
                ],
            ],
        ]);

        return redirect()->route('users.index')->with('status', 'User updated');
    }

    public function toggleMfa(Request $request, User $user): RedirectResponse
    {
        // Prevent self-modification
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'You cannot modify your own MFA requirement');
        }

        // If disabling MFA, use forceDisableMfa to properly clear all MFA data
        if ($user->mfa_enabled) {
            $user->forceDisableMfa();
            $action = 'disabled';
        } else {
            // Enabling MFA - just set the flag, user will need to complete setup
            $user->update(['mfa_enabled' => true]);
            $action = 'enabled';
        }

        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'user_mfa_toggled',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'severity' => 'warning',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'mfa_enabled' => !$user->mfa_enabled,
                'target_user' => $user->id,
            ],
        ]);

        return redirect()->route('users.index')->with('status', "MFA {$action} for user");
    }

    public function destroy(User $user): RedirectResponse
    {
        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account');
        }

        if ($user->hasRole('super-admin')) {
            return redirect()->route('users.index')->with('error', 'Cannot delete super-admin');
        }

        $old = $this->safeUserSnapshot($user);
        $oldRoles = $user->roles()->pluck('name')->toArray();

        $user->delete();

        $request = request();
        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'user_deleted',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'old' => $old,
                'old_roles' => $oldRoles,
            ],
        ]);

        return redirect()->route('users.index')->with('status', 'User moved to trash');
    }

    public function massDestroy(Request $request): RedirectResponse
    {
        $maxIds = (int) config('superadmin.bulk_delete_max_ids', 10);

        $data = $request->validate([
            'user_ids' => ['required', 'array', "max:{$maxIds}"],
            'user_ids.*' => ['exists:users,id'],
        ]);

        // Filter out current user
        $userIds = array_filter($data['user_ids'], fn($id) => $id != auth()->id());

        if (empty($userIds)) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account');
        }

        $users = User::whereIn('id', $userIds)->get();

        // Prevent deleting super-admins
        $superAdmins = $users->filter(fn($user) => $user->hasRole('super-admin'));
        if ($superAdmins->isNotEmpty()) {
            return redirect()->route('users.index')->with('error', 'Cannot delete super-admin users');
        }

        $count = 0;
        foreach ($users as $user) {
            $old = $this->safeUserSnapshot($user);
            $oldRoles = $user->roles()->pluck('name')->toArray();
            
            $user->delete();
            $count++;

            $this->audit->record([
                'user_id' => $request->user()?->id,
                'action' => 'user_mass_deleted',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'old' => $old,
                    'old_roles' => $oldRoles,
                ],
            ]);
        }

        return redirect()->route('users.index')->with('status', "{$count} user(s) moved to trash");
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        $request = request();
        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'user_restored',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'restored' => $this->safeUserSnapshot($user),
            ],
        ]);

        return redirect()->route('users.index')->with('status', 'User restored');
    }

    public function forceDestroy(int $id): RedirectResponse
    {
        $user = User::withTrashed()->findOrFail($id);

        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account');
        }

        if ($user->hasRole('super-admin')) {
            return redirect()->route('users.index')->with('error', 'Cannot permanently delete super-admin');
        }

        $old = $this->safeUserSnapshot($user);
        $oldRoles = $user->roles()->pluck('name')->toArray();

        $user->forceDelete();

        $request = request();
        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'user_permanently_deleted',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'old' => $old,
                'old_roles' => $oldRoles,
            ],
        ]);

        return redirect()->route('users.index')->with('status', 'User permanently deleted');
    }

    public function massForceDestroy(Request $request): RedirectResponse
    {
        $maxIds = (int) config('superadmin.bulk_delete_max_ids', 10);

        $data = $request->validate([
            'user_ids' => ['required', 'array', "max:{$maxIds}"],
            'user_ids.*' => ['integer'],
        ]);

        // Filter out current user
        $userIds = array_filter($data['user_ids'], fn($id) => $id != auth()->id());

        if (empty($userIds)) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account');
        }

        $users = User::withTrashed()->whereIn('id', $userIds)->get();

        // Prevent deleting super-admins
        $superAdmins = $users->filter(fn($user) => $user->hasRole('super-admin'));
        if ($superAdmins->isNotEmpty()) {
            return redirect()->route('users.index')->with('error', 'Cannot permanently delete super-admin users');
        }

        $count = 0;
        foreach ($users as $user) {
            $old = $this->safeUserSnapshot($user);
            $oldRoles = $user->roles()->pluck('name')->toArray();
            
            $user->forceDelete();
            $count++;

            $this->audit->record([
                'user_id' => $request->user()?->id,
                'action' => 'user_mass_permanently_deleted',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'old' => $old,
                    'old_roles' => $oldRoles,
                ],
            ]);
        }

        return redirect()->route('users.index')->with('status', "{$count} user(s) permanently deleted");
    }

    public function massRestore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_ids' => ['required', 'array'],
            'user_ids.*' => ['integer'],
        ]);

        $users = User::onlyTrashed()->whereIn('id', $data['user_ids'])->get();
        $count = 0;

        foreach ($users as $user) {
            $user->restore();
            $count++;

            $this->audit->record([
                'user_id' => $request->user()?->id,
                'action' => 'user_mass_restored',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'restored' => $this->safeUserSnapshot($user),
                ],
            ]);
        }

        return redirect()->route('users.index')->with('status', "{$count} user(s) restored");
    }

    private function inferPrimaryRole(array $roles): string
    {
        $priority = ['super-admin', 'admin', 'finance', 'worker', 'gov', 'registrar'];
        foreach ($priority as $r) {
            if (in_array($r, $roles, true)) {
                return $r;
            }
        }

        return 'worker';
    }

    private function safeUserSnapshot(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $attrs = $user->getAttributes();

        foreach (['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'] as $key) {
            unset($attrs[$key]);
        }

        return $attrs;
    }

    /**
     * Create a closure-based "unique" validation rule for encrypted columns.
     *
     * The standard `unique:users,column` rule uses raw SQL WHERE clauses that
     * cannot match against ciphertext stored by Eloquent Crypt mutators.
     * This loads all users and checks uniqueness in PHP where decryption runs.
     *
     * @param  string    $field    The encrypted field name (email, username, phone)
     * @param  int|null  $ignoreId User ID to exclude (for updates)
     */
    private function uniqueEncryptedRule(string $field, ?int $ignoreId = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($field, $ignoreId) {
            if ($value === null || $value === '') {
                return; // nullable fields — other rules handle required
            }

            $needle = strtolower((string) $value);

            $exists = User::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->get()
                ->contains(fn (User $u) => strtolower((string) $u->{$field}) === $needle);

            if ($exists) {
                $fail("The {$attribute} has already been taken.");
            }
        };
    }
}
