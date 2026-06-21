<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Services\TotpService;
use Endroid\QrCode\Builder\Builder;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MfaController extends Controller
{
    public function __construct(private readonly TotpService $totp)
    {
        // MFA controller doesn't need permission checks - users manage their own MFA
    }

    public function setup(Request $request): View
    {
        $user = $request->user();

        $secret = $this->safeSecret($user);

        $issuer = config('app.name', 'PUMP');
        $uri = $this->totp->provisioningUri($issuer, $user->email, $secret);

        return view('super.mfa.setup', [
            'user' => $user,
            'qrUri' => $uri,
            'secret' => $secret,
            'secretMasked' => $this->totp->maskSecret($secret),
        ]);
    }

    public function qr(Request $request): Response
    {
        $user = $request->user();

        $issuer = config('app.name', 'PUMP');
        $secret = $this->safeSecret($user);
        $uri = $this->totp->provisioningUri($issuer, $user->email, $secret);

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

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $secret = $this->safeSecret($user);
        if (! $secret || ! $this->totp->verify($secret, $data['code'])) {
            return back()->withErrors(['code' => 'Invalid code']);
        }

        $recovery = [];
        for ($i = 0; $i < 8; $i++) {
            $recovery[] = Str::upper(Str::random(10));
        }

        $user->update([
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
            'mfa_recovery_codes' => $recovery,
        ]);

        $request->session()->put('mfa_verified', true);

        return redirect()->route('super.mfa.recovery');
    }

    public function recovery(Request $request): View
    {
        $user = $request->user();

        return view('super.mfa.recovery', [
            'codes' => $this->safeRecoveryCodes($user),
        ]);
    }

    public function verify(): View
    {
        return view('super.mfa.verify');
    }

    public function verifySubmit(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $code = trim((string) $data['code']);

        $ok = false;
        $secret = $this->safeSecret($user);
        if ($secret && $this->totp->verify($secret, $code)) {
            $ok = true;
        }

        $recoveryCodes = $this->safeRecoveryCodes($user);
        if (! $ok && is_array($recoveryCodes)) {
            $idx = array_search($code, $recoveryCodes, true);
            if ($idx !== false) {
                unset($recoveryCodes[$idx]);
                $user->update(['mfa_recovery_codes' => array_values($recoveryCodes)]);
                $ok = true;
            }
        }

        if (! $ok) {
            return back()->withErrors(['code' => 'Invalid code']);
        }

        $request->session()->put('mfa_verified', true);

        return redirect()->route('super.dashboard');
    }

    private function safeSecret($user): ?string
    {
        try {
            $secret = $user->mfa_secret;
            if (! $secret) {
                $newSecret = $this->totp->generateSecret();
                DB::table('users')->where('id', $user->id)->update([
                    'mfa_secret' => Crypt::encryptString($newSecret),
                    'mfa_enabled' => false,
                    'mfa_confirmed_at' => null,
                    'mfa_recovery_codes' => null,
                ]);

                $user->refresh();

                $secret = $user->mfa_secret;
            }

            return $secret;
        } catch (DecryptException $e) {
            $newSecret = $this->totp->generateSecret();
            DB::table('users')->where('id', $user->id)->update([
                'mfa_secret' => Crypt::encryptString($newSecret),
                'mfa_enabled' => false,
                'mfa_confirmed_at' => null,
                'mfa_recovery_codes' => null,
            ]);

            $user->refresh();

            return $user->mfa_secret;
        }
    }

    private function safeRecoveryCodes($user): array
    {
        try {
            return $user->mfa_recovery_codes ?? [];
        } catch (DecryptException $e) {
            DB::table('users')->where('id', $user->id)->update(['mfa_recovery_codes' => null]);

            $user->refresh();

            return [];
        }
    }
}
