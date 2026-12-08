<?php

namespace App\Http\Controllers;

use App\Services\TotpVerifier;
use Illuminate\Http\Request;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request)
    {
        if (! $request->user()->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('home');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request, TotpVerifier $totp)
    {
        $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6,8}$/']]);
        $user = $request->user();

        abort_unless($user->hasEnabledTwoFactorAuthentication(), 403);

        if (! $totp->verify($user, $request->string('code')->toString())) {
            return back()->withErrors(['code' => 'Invalid authentication code.']);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'two_factor_verified_at' => now()->getTimestamp(),
            'two_factor_verified_user_id' => $user->id,
        ]);

        return redirect()->intended(route('home'));
    }
}
