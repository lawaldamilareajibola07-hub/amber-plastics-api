<?php

// ════════════════════════════════════════════════════════════════════════════
// PUBLIC AUTH ROUTES  —  no token required
// ════════════════════════════════════════════════════════════════════════════

// Webhooks (public — no auth)
Route::prefix('webhooks')->group(function () {
    Route::post('/paystack',     [App\Http\Controllers\WebhookController::class, 'paystack']);
    Route::post('/flutterwave',  [App\Http\Controllers\WebhookController::class, 'flutterwave']);
});

// Auth
Route::prefix('auth')->group(function () {
    Route::post('/register',        [App\Http\Controllers\Auth\RegisterController::class,  'register']);
    Route::post('/login',           [App\Http\Controllers\Auth\LoginController::class,     'login']);
    Route::post('/forgot-password', [App\Http\Controllers\Auth\PasswordController::class,  'forgotPassword']);
    Route::post('/reset-password',  [App\Http\Controllers\Auth\PasswordController::class,  'resetPassword']);

    // 2FA verify (public – called before the user is fully authenticated)
    Route::post('/2fa/verify',      [App\Http\Controllers\Auth\TwoFactorController::class, 'verify']);
});