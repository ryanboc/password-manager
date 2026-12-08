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

        if (! $user) {
            return $next($request);
        }

        // Before 2FA is enrolled, only the enrollment pages are reachable.
        // Once it is enrolled, the enrollment pages are protected like the vault, so a
        // stolen master password alone can never view, reset or disable the second factor.
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return $request->routeIs('two-factor.settings', 'vault-two-factor.*')
                ? $next($request)
                : redirect()->route('two-factor.settings');
        }

        // Bind the verification to both this user and this session, and keep it short-lived.
        $verifiedAt = $request->session()->get('two_factor_verified_at');
        $isVerified = $request->session()->get('two_factor_verified_user_id') === $user->id
            && is_int($verifiedAt)
            && $verifiedAt >= now()->subHour()->getTimestamp();

        if (! $isVerified) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
