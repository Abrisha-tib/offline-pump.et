<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAccountRequest;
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

        return view('admin.account.edit', compact('user'));
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $oldName = $user->name;
        $update = ['name' => $data['name']];
        $passwordChanged = false;
        $localeChanged = false;

        // Update locale if provided
        if (! empty($data['locale'])) {
            $oldLocale = $user->locale;
            $update['locale'] = $data['locale'];
            $localeChanged = $oldLocale !== $data['locale'];
        }

        if (! empty($data['new_password'])) {
            $update['password'] = Hash::make($data['new_password']);
            $passwordChanged = true;
        }

        $user->update($update);

        // Apply locale immediately if changed
        if ($localeChanged) {
            app()->setLocale($data['locale']);
        }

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
                    'password' => $passwordChanged,
                    'locale' => $localeChanged,
                ],
            ],
        ]);

        // Get success message based on current locale
        $message = app()->getLocale() === 'am' 
            ? 'መለያ በተሳካ ሁኔታ ተዘምኗል።' 
            : 'Account updated successfully.';

        return redirect()->route('account.edit')->with('status', $message);
    }
}
