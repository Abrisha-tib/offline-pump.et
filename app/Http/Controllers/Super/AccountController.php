<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Http\Requests\Super\UpdateAccountRequest;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
        // Account management doesn't need permission checks - users manage their own account
    }

    public function edit(): View
    {
        $user = request()->user();

        return view('super.account.edit', compact('user'));
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validated();

        $oldName = $user->name;
        $oldEmail = $user->email;

        $update = [
            'name' => $data['name'],
            'email' => $data['email'],
        ];

        $passwordChanged = false;

        if (! empty($data['new_password'])) {
            $update['password'] = Hash::make($data['new_password']);
            $passwordChanged = true;
        }

        $user->update($update);

        if ($passwordChanged) {
            Auth::logoutOtherDevices($data['new_password']);
        }

        $this->audit->record([
            'user_id' => $user?->id,
            'action' => 'account.updated',
            'auditable_type' => get_class($user),
            'auditable_id' => $user?->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'changed' => [
                    'name' => $oldName !== $data['name'],
                    'email' => $oldEmail !== $data['email'],
                    'password' => $passwordChanged,
                ],
            ],
        ]);

        return redirect()->route('super.account.edit')->with('status', 'Account updated');
    }
}
