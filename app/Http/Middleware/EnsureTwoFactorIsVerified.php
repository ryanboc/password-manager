<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureTwoFactorIsVerified
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        // Bind the verification to both this user and this session, and keep it short-lived.
        $verifiedAt = $request->session()->get('two_factor_verified_at');
        $isVerified = $request->session()->get('two_factor_verified_user_id') === $user?->id
            && is_int($verifiedAt)
            && $verifiedAt >= now()->subHour()->getTimestamp();

        if (! $user || $request->is('two-factor-challenge') || $request->is('two-factor-authentication*')) {
            return $next($request);
        }

        // The vault is unavailable until an authenticator has been enrolled and confirmed.
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('two-factor.settings');
        }

        if (! $isVerified) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
