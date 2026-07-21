<?php

use App\Modules\Access\Support\ModuleBootstrap;
use App\Modules\Badge\Http\Controllers\BadgeController;
use App\Modules\Badge\Http\Controllers\BadgeMediaController;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use Illuminate\Support\Facades\Route;

/*
 * M3 Verifiable Resident Badge API (badge.md). The /me/badge* surfaces are
 * NO-TENANT (the badge belongs to the user via their occupancy) and are reachable
 * by a restricted stayer token (me:badge ability) as well as full tokens.
 */
ModuleBootstrap::boot();

Route::prefix('api/v1')
    ->middleware(['auth:sanctum', EnsureTokenAbilities::class.':me:badge'])
    ->group(function () {
        Route::middleware('throttle:throttle.default')->group(function () {
            Route::get('/me/badge', [BadgeController::class, 'show']);
            Route::get('/me/badges', [BadgeController::class, 'index']);
            Route::get('/me/occupancies/{occupancy}/badge', [BadgeController::class, 'forOccupancy']);
        });

        // Client-forced rotation honors the 24h floor; throttle.badge-verify.
        Route::post('/me/badge/rotate', [BadgeController::class, 'rotate'])
            ->middleware('throttle:throttle.badge-verify');
    });

// Short-TTL signed badge photo (SECURITY.md 10.7).
Route::prefix('api/v1')->middleware(['auth:sanctum', 'signed'])->group(function () {
    Route::get('/me/badges/{badge}/photo', [BadgeMediaController::class, 'show'])->name('badge.photo');
});
