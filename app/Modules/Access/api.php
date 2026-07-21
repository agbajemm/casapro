<?php

use App\Modules\Access\Http\Controllers\AccessCodeController;
use App\Modules\Access\Http\Controllers\GateController;
use App\Modules\Access\Http\Controllers\GateLogController;
use App\Modules\Access\Http\Controllers\MediaController;
use App\Modules\Access\Http\Controllers\ReportController;
use App\Modules\Access\Http\Controllers\ScreeningController;
use App\Modules\Access\Http\Controllers\SosController;
use App\Modules\Access\Http\Controllers\VehicleController;
use App\Modules\Access\Http\Controllers\VisitorController;
use App\Modules\Access\Http\Controllers\WatchlistController;
use App\Modules\Access\Support\ModuleBootstrap;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Core\Http\Middleware\RequireStepUp;
use App\Modules\Payments\Http\Middleware\EnsureIdempotency;
use Illuminate\Support\Facades\Route;

/*
 * M2 Access and Security API (access.md). Every route names a Policy (enforced in
 * the controller) and a throttle class. Tenant routes carry auth:sanctum + estate
 * (ResolveEstate membership gate) + EnsureTokenAbilities:full (a restricted stayer
 * token is rejected at 403 on these perimeter surfaces).
 */
ModuleBootstrap::boot();

Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full'])
    ->group(function () {

        Route::middleware('throttle:throttle.default')->group(function () {
            // Visitor access codes (create is IDEMPOTENT).
            Route::post('/access-codes', [AccessCodeController::class, 'store'])->middleware(EnsureIdempotency::class);
            Route::get('/access-codes', [AccessCodeController::class, 'index']);
            Route::get('/access-codes/{code}', [AccessCodeController::class, 'show']);
            Route::post('/access-codes/{code}/revoke', [AccessCodeController::class, 'revoke']);
            Route::post('/visitors', [VisitorController::class, 'store']);

            // Gate Station operations (security role).
            Route::post('/gate/plate-lookup', [GateController::class, 'plateLookup']);
            Route::post('/gate/walk-ins', [GateController::class, 'walkIn']);
            Route::post('/gate/logs/{log}/exit', [GateController::class, 'logExit']);

            // Gate logs and reports.
            Route::get('/gate-logs', [GateLogController::class, 'index']);
            Route::get('/gate-logs/{log}', [GateLogController::class, 'show']);
            Route::get('/reports/entry-exit', [ReportController::class, 'entryExit']);

            // Vehicles.
            Route::get('/vehicles', [VehicleController::class, 'index']);
            Route::post('/vehicles', [VehicleController::class, 'store']);
            Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show']);
            Route::patch('/vehicles/{vehicle}', [VehicleController::class, 'update']);
            Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy']);

            // Watchlist.
            Route::get('/watchlist', [WatchlistController::class, 'index']);
            Route::post('/watchlist', [WatchlistController::class, 'store']);
            Route::delete('/watchlist/{entry}', [WatchlistController::class, 'destroy']);

            // Panic / SOS.
            Route::post('/sos', [SosController::class, 'raise']);
        });

        // Gate verify: uniform-time, throttle.badge-verify.
        Route::post('/gate/verify', [GateController::class, 'verify'])
            ->middleware('throttle:throttle.badge-verify');

        // Screening: audited, tighter throttle.credential-reveal (SEC-P2-12).
        Route::post('/screening', [ScreeningController::class, 'run'])
            ->middleware('throttle:throttle.credential-reveal');

        // Step-up gated: network share and gate-log export.
        Route::middleware(['throttle:throttle.default', RequireStepUp::class])->group(function () {
            Route::post('/watchlist/{entry}/share-network', [WatchlistController::class, 'shareNetwork']);
            Route::post('/gate-logs/export', [GateLogController::class, 'export']);
        });
    });

// Short-TTL signed media (SECURITY.md 10.7). The signature is the authorization;
// still behind auth:sanctum.
Route::prefix('api/v1')->middleware(['auth:sanctum', 'signed'])->group(function () {
    Route::get('/media/visitors/{visitor}/photo', [MediaController::class, 'visitorPhoto'])->name('access.visitor.photo');
    Route::get('/media/gate-logs/{log}/photo', [MediaController::class, 'gateLogPhoto'])->name('access.gatelog.photo');
});
