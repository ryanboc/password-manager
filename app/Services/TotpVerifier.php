<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;

class TotpVerifier
{
    public function __construct(private Google2FA $google2fa)
    {
    }

    /**
     * Verify a TOTP code and refuse to accept the same (or an older) code twice,
     * so a code observed by an attacker cannot be replayed within its 30s window.
     */
    public function verify(User $user, string $code): bool
    {
        if (is_null($user->two_factor_secret)) {
            return false;
        }

        $key = 'totp-last-timestep:'.$user->id;

        return Cache::lock($key.':lock', 5)->block(5, function () use ($user, $code, $key) {
            $timestep = $this->google2fa->verifyKeyNewer(
                decrypt($user->two_factor_secret),
                $code,
                (int) Cache::get($key, 0),
            );

            if ($timestep === false) {
                return false;
            }

            Cache::put($key, $timestep, now()->addMinutes(10));

            return true;
        });
    }
}
