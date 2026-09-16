<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Fortify\RecoveryCode;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthenticationController extends Controller
{
    public function index(Request $request)
    {
        return view('auth.two-factor-auth', ['user' => $request->user()]);
    }

    public function store(Request $request, Google2FA $google2fa)
    {
        $user = $request->user();

        if (is_null($user->two_factor_secret)) {
            $user->forceFill([
                'two_factor_secret' => encrypt($google2fa->generateSecretKey()),
                'two_factor_recovery_codes' => encrypt(json_encode(array_map(
                    fn () => RecoveryCode::generate(),
                    range(1, 8),
                ))),
                'two_factor_confirmed_at' => null,
            ])->save();
        }

        return redirect()->route('two-factor.settings');
    }

    public function confirm(Request $request, Google2FA $google2fa)
    {
        $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6,8}$/']]);
        $user = $request->user();

        abort_if(is_null($user->two_factor_secret), 404);

        if (! $google2fa->verifyKey(decrypt($user->two_factor_secret), $request->string('code')->toString())) {
            return back()->withErrors(['code' => 'Invalid authentication code.']);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $request->session()->regenerate();
        $request->session()->put([
            'two_factor_verified_at' => now()->getTimestamp(),
            'two_factor_verified_user_id' => $user->id,
        ]);

        return redirect()->route('two-factor.settings')
            ->with('success', 'Two-factor authentication is enabled. Save your recovery codes now.')
            ->with('recovery_codes', $user->recoveryCodes());
    }

    public function destroy(Request $request)
    {
        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $request->session()->forget(['two_factor_verified_at', 'two_factor_verified_user_id']);

        return redirect()->route('two-factor.settings')->with('success', 'Two-factor authentication has been disabled.');
    }
}
