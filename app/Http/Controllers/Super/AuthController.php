<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct()
    {
        // Auth controller doesn't need permission checks - handles login/logout
    }

    public function showLoginForm(): View
    {
        return view('super.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        // NOTE: Auth::attempt() uses raw SQL WHERE clauses (e.g. WHERE email = ?),
        // but the email column is encrypted via Eloquent attribute mutators.
        // We must find the user in PHP where the decryption accessor runs.
        $user = User::query()
            ->whereNull('tenant_id')
            ->where('role', 'super-admin')
            ->get()
            ->first(fn (User $u) => strtolower((string) $u->email) === strtolower($credentials['email']));

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['email' => 'Invalid credentials'])->onlyInput('email');
        }

        Auth::login($user, $remember);

        $request->session()->regenerate();
        $request->session()->forget('super_mfa_passed');

        if (! $user->hasRole('super-admin')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Unauthorized'])->onlyInput('email');
        }

        return Redirect::to(route('super.dashboard'));
    }
}
