<?php

// ════════════════════════════════════════════════════════════════════════════
// SHARED ROUTES  —  available to ALL authenticated users (admin + distributor)
// ════════════════════════════════════════════════════════════════════════════

// Auth (protected)
Route::post('/auth/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout']);
Route::get('/auth/me',      [App\Http\Controllers\Auth\LoginController::class, 'me']);

// 2FA management (authenticated user)
Route::post('/auth/2fa/enable',  [App\Http\Controllers\Auth\TwoFactorController::class, 'enable']);
Route::post('/auth/2fa/disable', [App\Http\Controllers\Auth\TwoFactorController::class, 'disable']);

// ── Notifications ─────────────────────────────────────────────────────────
Route::prefix('notifications')->group(function () {
    Route::get('/',               [App\Http\Controllers\NotificationController::class, 'index']);
    Route::get('/pending-popups', [App\Http\Controllers\NotificationController::class, 'pendingPopups']); // ← NEW
    Route::post('/{id}/read',     [App\Http\Controllers\NotificationController::class, 'markRead']);
    Route::post('/read-all',      [App\Http\Controllers\NotificationController::class, 'markAllRead']);
    Route::delete('/{id}',        [App\Http\Controllers\NotificationController::class, 'destroy']);
    Route::delete('/',            [App\Http\Controllers\NotificationController::class, 'clearAll']);

    // Admin only
    Route::post('/broadcast', [App\Http\Controllers\NotificationController::class, 'broadcast']);
});

// ── Invoices ──────────────────────────────────────────────────────────────
Route::prefix('invoices')->group(function () {
    Route::get('/order/{orderNumber}',    [App\Http\Controllers\InvoiceController::class, 'generateInvoice']);
    Route::get('/proforma/{orderNumber}', [App\Http\Controllers\InvoiceController::class, 'generateProforma']);
    Route::get('/statement',              [App\Http\Controllers\InvoiceController::class, 'generateStatement']);
});

// ── Language ──────────────────────────────────────────────────────────────
Route::prefix('language')->group(function () {
    Route::get('/',             [App\Http\Controllers\LanguageController::class, 'index']);
    Route::get('/{language}',   [App\Http\Controllers\LanguageController::class, 'getTranslations']);
    Route::post('/set',         [App\Http\Controllers\LanguageController::class, 'setLanguage']);
});
// Preferences
    Route::prefix('preferences')->group(function () {
        Route::get('/',        [App\Http\Controllers\PreferencesController::class, 'index']);
        Route::post('/theme',  [App\Http\Controllers\PreferencesController::class, 'updateTheme']);
        Route::post('/',       [App\Http\Controllers\PreferencesController::class, 'update']);
    });