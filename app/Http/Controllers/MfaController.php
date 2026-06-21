<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\TotpService;
use Endroid\QrCode\Builder\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class MfaController extends Controller
{
    public function __construct(
        private readonly TotpService $totp,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Show MFA setup page
     */
    public function setup(Request $request)
    {
        $user = $request->user();

        if ($user->hasMfaConfigured()) {
            return redirect()->route('dashboard')->with('info', 'MFA is already enabled');
        }

        // Generate new secret
        $secret = $this->totp->generateSecret();
        Session::put('mfa_setup_secret', $secret);

        return view('mfa.setup', [
            'secret' => $secret,
        ]);
    }

    /**
     * Get QR code image
     */
    public function qr(Request $request)
    {
        $secret = Session::get('mfa_setup_secret');

        if (!$secret) {
            return redirect()->route('mfa.setup');
        }

        $user = $request->user();
        $issuer = config('app.name', 'PUMP');
        $accountName = $user->email ?? $user->username;
        $uri = $this->totp->provisioningUri($issuer, $accountName, $secret);

        $builder = new Builder;
        $result = $builder->build(
            data: $uri,
            size: 240,
            margin: 8
        );

        return response($result->getString(), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /**
     * Confirm MFA setup with verification code
     */
    public function confirm(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        $user = $request->user();
        $secret = Session::get('mfa_setup_secret');

        if (!$secret) {
            return back()->with('error', 'MFA setup session expired. Please start over.');
        }

        // Verify the code
        $valid = $this->totp->verify($secret, $request->code);

        if (!$valid) {
            return back()->with('error', 'Invalid verification code');
        }

        // Enable MFA for user
        $user->enableMfa($secret);

        // Log the action
        $this->auditService->record([
            'user_id' => $user->id,
            'action' => 'mfa_enabled',
            'severity' => 'info',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'method' => 'totp',
            ],
        ]);

        // Clear session
        Session::forget('mfa_setup_secret');
        Session::put('mfa_verified', true);

        return redirect()->route('dashboard')->with('success', 'MFA enabled successfully');
    }

    /**
     * Show recovery codes
     */
    public function recovery(Request $request)
    {
        $user = $request->user();

        if (!$user->hasMfaConfigured()) {
            return redirect()->route('mfa.setup');
        }

        // Generate recovery codes if not exists
        if (!$user->mfa_recovery_codes) {
            $codes = [];
            for ($i = 0; $i < 8; $i++) {
                $codes[] = strtoupper(\Illuminate\Support\Str::random(10));
            }
            $user->update(['mfa_recovery_codes' => $codes]);
        } else {
            $codes = $user->mfa_recovery_codes;
        }

        return view('mfa.recovery', ['codes' => $codes]);
    }

    /**
     * Show MFA verification page
     */
    public function verify(Request $request)
    {
        $user = $request->user();

        if (!$user->requiresMfa()) {
            return redirect()->route('dashboard');
        }

        if (!$user->hasMfaConfigured()) {
            return redirect()->route('mfa.setup');
        }

        if (Session::get('mfa_verified')) {
            return redirect()->route('dashboard');
        }

        return view('mfa.verify');
    }

    /**
     * Submit MFA verification code
     */
    public function verifySubmit(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        $user = $request->user();

        if (!$user->hasMfaConfigured()) {
            return back()->with('error', 'MFA is not configured');
        }

        // Verify the code
        $valid = $this->totp->verify($user->mfa_secret, $request->code);

        if (!$valid) {
            return back()->with('error', 'Invalid verification code');
        }

        // Mark as verified for this session
        Session::put('mfa_verified', true);

        // Log the action
        $this->auditService->record([
            'user_id' => $user->id,
            'action' => 'mfa_verified',
            'severity' => 'info',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->intended(route('dashboard'));
    }

    // MFA disable removed - only super admins can disable MFA for users via UserController
}
