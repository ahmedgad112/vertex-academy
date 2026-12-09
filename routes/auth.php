<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\EnrolmentEmailCodeController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetCodeController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\TwoFactorSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:10,10');

    Route::post('register/email-code', [EnrolmentEmailCodeController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('register.email-code.send');

    Route::post('register/email-code/verify', [EnrolmentEmailCodeController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('register.email-code.verify');

    Route::get('login', [AuthenticatedSessionController::class, 'chooser'])
        ->name('login');

    foreach (['student', 'instructor', 'admin'] as $portal) {
        Route::get("{$portal}/login", [AuthenticatedSessionController::class, 'create'])
            ->defaults('portal', $portal)
            ->name("{$portal}.login");

        Route::post("{$portal}/login", [AuthenticatedSessionController::class, 'store'])
            ->defaults('portal', $portal)
            ->middleware('throttle:30,1');
    }

    Route::get('two-factor-challenge', [TwoFactorChallengeController::class, 'create'])
        ->name('two-factor.login');

    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('two-factor.login.store');

    Route::get('auth/google', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:20,1')
        ->name('auth.google');

    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:20,1')
        ->name('auth.google.callback');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('forgot-password/verify', [PasswordResetCodeController::class, 'create'])
        ->name('password.code');

    Route::post('forgot-password/verify', [PasswordResetCodeController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('password.verify');

    Route::get('forgot-password/new-password', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('forgot-password/new-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('password.update');

    Route::middleware('throttle:10,1')->group(function () {
        Route::post('user/two-factor', [TwoFactorSettingsController::class, 'store'])->name('two-factor.enable');
        Route::post('user/two-factor/confirm', [TwoFactorSettingsController::class, 'confirm'])->name('two-factor.confirm');
        Route::post('user/two-factor/recovery-codes', [TwoFactorSettingsController::class, 'regenerateRecoveryCodes'])->name('two-factor.recovery-codes');
        Route::delete('user/two-factor', [TwoFactorSettingsController::class, 'destroy'])->name('two-factor.disable');
    });

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
