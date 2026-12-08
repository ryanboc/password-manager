<?php

use App\Http\Controllers\PasswordController;
use App\Http\Controllers\TwoFactorAuthenticationController;
use App\Http\Controllers\TwoFactorChallengeController;
use App\Http\Middleware\EnsureTwoFactorIsVerified;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Auth::routes(['verify' => true]);

// 2FA enrollment is the only account-security page reachable before 2FA is active.
// Once 2FA is active, these pages also require a verified 2FA session (see EnsureTwoFactorIsVerified).
Route::middleware(['auth', 'verified', EnsureTwoFactorIsVerified::class, 'password.confirm'])->group(function () {
    Route::get('/two-factor-authentication', [TwoFactorAuthenticationController::class, 'index'])->name('two-factor.settings');
    Route::post('/two-factor-authentication', [TwoFactorAuthenticationController::class, 'store'])->name('vault-two-factor.enable');
    Route::post('/two-factor-authentication/confirm', [TwoFactorAuthenticationController::class, 'confirm'])
        ->middleware('throttle:5,1')
        ->name('vault-two-factor.confirm');
    Route::delete('/two-factor-authentication', [TwoFactorAuthenticationController::class, 'destroy'])
        ->middleware('throttle:5,1')
        ->name('vault-two-factor.disable');
});

Route::middleware(['auth', 'verified', EnsureTwoFactorIsVerified::class])->group(function () {
    Route::view('/home', 'home')->name('home');

    // A recent master-password confirmation is required before vault data is read or changed.
    Route::middleware('password.confirm')->group(function () {
        Route::resource('passwords', PasswordController::class)->except('show');
        Route::post('/passwords/{password}/reveal', [PasswordController::class, 'reveal'])
            ->middleware('throttle:10,1')
            ->name('passwords.reveal');
    });
});

Route::middleware(['auth', 'verified', 'throttle:5,1'])->group(function () {
    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor.store');
});
