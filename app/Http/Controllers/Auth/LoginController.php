<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function showLoginForm(): View
    {
        return view('auth.login', ['biller' => Tenant::get()]);
    }

    public function login(Request $request): RedirectResponse
    {
        // Determine if this is super admin (email) or tenant (username) login
        $isSuperAdmin = str_contains($request->getHost(), 'super.');

        if ($isSuperAdmin) {
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required'],
            ]);
        } else {
            $credentials = $request->validate([
                'username' => ['required', 'string'],
                'password' => ['required'],
            ]);
        }

        $remember = $request->boolean('remember');

        // NOTE: Auth::attempt() uses raw SQL WHERE clauses (e.g. WHERE username = ?),
        // but the username/email columns are encrypted via Eloquent attribute mutators.
        // Raw SQL cannot match against ciphertext, so we must find the user in PHP
        // where the decryption accessor runs, then verify the password manually.
        $user = $this->findUserByCredentials($credentials, $isSuperAdmin);

        if (! $user || ! \Illuminate\Support\Facades\Hash::check($credentials['password'], $user->password)) {
            $this->audit->record([
                'user_id' => null,
                'action' => 'auth.login_failed',
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'identifier' => $isSuperAdmin ? $credentials['email'] : $credentials['username'],
                ],
            ]);

            return back()->withErrors([
                $isSuperAdmin ? 'email' : 'username' => 'Invalid credentials'
            ])->onlyInput($isSuperAdmin ? 'email' : 'username');
        }

        Auth::login($user, $remember);

        $request->session()->regenerate();

        $user = $request->user();

        $roleValue = $user?->role;
        if ($roleValue instanceof RoleType) {
            $roleValue = $roleValue->value;
        }

        $this->audit->record([
            'user_id' => $user?->id,
            'action' => 'auth.login',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'role' => $roleValue,
            ],
        ]);

        if ($user?->hasRole('super-admin')) {
            return Redirect::to('https://super.' . config('app.domain'));
        }

        $tenantId = Tenant::id();
        if ($tenantId && (int) $user->tenant_id !== (int) $tenantId) {
            $this->audit->record([
                'user_id' => $user?->id,
                'action' => 'auth.unauthorized_tenant',
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => [
                    'tenant_id' => $tenantId,
                    'user_tenant_id' => $user?->tenant_id,
                ],
            ]);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                $isSuperAdmin ? 'email' : 'username' => 'Unauthorized for this town.'
            ])->onlyInput($isSuperAdmin ? 'email' : 'username');
        }

        return Redirect::to($this->redirectPathForRole($user->role));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user        = $request->user();
        $isSuperAdmin = $user?->hasRole('super-admin') ?? false;

        $this->audit->record([
            'user_id'    => $user?->id,
            'action'     => 'auth.logout',
            'ip'         => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $appDomain = config('app.domain');

        if ($isSuperAdmin) {
            return Redirect::to('https://super.' . $appDomain . '/login');
        }

        // Redirect back to the current subdomain's login page.
        // The subdomain is still in the request host at this point.
        return Redirect::to(route('login'));
    }

    /**
     * Find a user by encrypted credentials (username or email).
     *
     * Auth::attempt() uses raw SQL WHERE clauses which cannot match against
     * ciphertext stored by the Eloquent Crypt mutators. Instead, we load
     * candidate users scoped by tenant/role and match in PHP.
     */
    private function findUserByCredentials(array $credentials, bool $isSuperAdmin): ?User
    {
        $query = User::query();

        if ($isSuperAdmin) {
            // Super admins have no tenant_id and role = super-admin
            $query->whereNull('tenant_id')->where('role', 'super-admin');
            $needle = strtolower($credentials['email']);

            return $query->get()->first(
                fn (User $u) => strtolower((string) $u->email) === $needle
            );
        }

        // Tenant users — scope by tenant_id to keep the result set small
        $tenantId = Tenant::id();
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $needle = strtolower($credentials['username']);

        return $query->get()->first(
            fn (User $u) => strtolower((string) $u->username) === $needle
        );
    }

    private function redirectPathForRole(RoleType|string $role): string
    {
        $roleValue = $role instanceof RoleType ? $role->value : $role;

        return match ($roleValue) {
            RoleType::SUPER_ADMIN->value => route('super.dashboard'),
            RoleType::ADMIN->value => route('dashboard'),
            RoleType::FINANCE->value => route('dashboard'),
            RoleType::WORKER->value => route('dashboard'),
            RoleType::GOV->value => route('dashboard'),
            RoleType::REGISTRAR->value => route('dashboard'),
            default => '/'
        };
    }
}
