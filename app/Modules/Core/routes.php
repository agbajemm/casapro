<?php

use App\Modules\Core\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

/*
 * Core web (session) routes (PLAYBOOK 2.3, 2.5). Loaded under the `web` middleware
 * group by ModuleServiceProvider. This is the Sanctum SPA/session login that makes
 * the Inertia consoles reachable in a browser; the API token login lives in
 * api.php. routes/web.php stays orchestrator-owned (shared landing/styleguide).
 */

// Guest: login + the 2FA challenge (the user is not yet authenticated during 2FA).
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'show'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/login/challenge', [WebAuthController::class, 'showChallenge'])->name('login.challenge');
    Route::post('/login/challenge', [WebAuthController::class, 'challenge']);
});

// Authenticated (session). This is the group the console/HQ/resident Inertia
// shells sit behind; other modules register their console routes under the same
// auth (+ estate) pattern.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [WebAuthController::class, 'verifyNotice'])->name('verification.notice');

    // Verified-account surfaces (auth + verified). The /hq web routes live in
    // app/Modules/HQ/routes.php (cross-estate reads stay inside HQ).
    Route::middleware('verified')->group(function () {
        Route::get('/home', [WebAuthController::class, 'home'])->name('resident.home');

        // Tenant-scoped estate console (estate slug prefix + ResolveEstate).
        Route::prefix('/e/{estate}')->middleware('estate')->group(function () {
            Route::get('/console', [WebAuthController::class, 'console'])->name('console.home');
            Route::get('/console/approvals', [WebAuthController::class, 'approvals'])->name('console.approvals');
        });
    });
});
