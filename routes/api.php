<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes  —  Amber Prime Plastics
|--------------------------------------------------------------------------
|
| Route files are split by role/concern for maintainability:
|
|   routes/api/auth.php         — public auth & webhook routes (no token)
|   routes/api/shared.php       — protected routes for ALL authenticated users
|   routes/api/admin.php        — protected routes for admin staff only
|   routes/api/distributor.php  — protected routes for distributors only
|
*/

Route::prefix('v1')->group(function () {

    // ── Public routes (no auth required) ─────────────────────────────────
    require base_path('routes/api/auth.php');

    // ── Protected routes (Sanctum token required) ─────────────────────────
    Route::middleware('auth:sanctum')->group(function () {

        require base_path('routes/api/shared.php');
        require base_path('routes/api/admin.php');
        require base_path('routes/api/distributor.php');

    }); // end auth:sanctum

}); // end v1