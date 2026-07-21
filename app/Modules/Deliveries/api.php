<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Deliveries\Http\Controllers\ConsoleDeliveryController;
use App\Modules\Deliveries\Http\Controllers\DeliveryController;
use App\Modules\Deliveries\Http\Controllers\DeliverySettingController;
use App\Modules\Deliveries\Http\Controllers\GateDeliveryController;
use App\Modules\Deliveries\Http\Controllers\LockerController;
use App\Modules\Deliveries\Http\Controllers\MediaController;
use App\Modules\Deliveries\Http\Controllers\SavedVendorController;
use App\Modules\Deliveries\Support\DeliveriesBootstrap;
use App\Modules\Payments\Http\Middleware\EnsureIdempotency;
use Illuminate\Support\Facades\Route;

/*
 * M15 Deliveries API (deliveries.md). Every route names a Policy (enforced in the
 * controller) and a throttle class. Tenant routes carry auth:sanctum + estate
 * (ResolveEstate membership gate) + EnsureTokenAbilities:full (a restricted stayer
 * token is rejected 403). State transitions carry EnsureIdempotency; handover and the
 * SCAFFOLD locker release run under throttle.badge-verify (uniform-time). No endpoint
 * grants entry (SECURITY.md 17.2).
 */
DeliveriesBootstrap::boot();

Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full'])
    ->group(function () {

        Route::middleware('throttle:throttle.default')->group(function () {
            // Resident deliveries.
            Route::get('/deliveries', [DeliveryController::class, 'index']);
            Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show']);
            Route::post('/deliveries', [DeliveryController::class, 'store'])->middleware(EnsureIdempotency::class);
            Route::post('/deliveries/{delivery}/hold', [DeliveryController::class, 'hold']);
            Route::post('/deliveries/{delivery}/release', [DeliveryController::class, 'release']);

            // Guard (Gate Station) delivery panel.
            Route::get('/gate/deliveries', [GateDeliveryController::class, 'index']);
            Route::get('/gate/deliveries/units', [GateDeliveryController::class, 'units']);
            Route::post('/gate/deliveries', [GateDeliveryController::class, 'walkUp']);
            Route::post('/gate/deliveries/{delivery}/arrive', [GateDeliveryController::class, 'arrive'])->middleware(EnsureIdempotency::class);
            Route::post('/gate/deliveries/{delivery}/custody', [GateDeliveryController::class, 'custody'])->middleware(EnsureIdempotency::class);

            // Manager console.
            Route::get('/console/deliveries', [ConsoleDeliveryController::class, 'index']);
            Route::get('/console/deliveries/analytics', [ConsoleDeliveryController::class, 'analytics']);
            Route::get('/console/deliveries/settings', [DeliverySettingController::class, 'show']);
            Route::put('/console/deliveries/settings', [DeliverySettingController::class, 'update']);

            // SCAFFOLD locker (bank availability + assign; inert until configured).
            Route::get('/gate/deliveries/lockers', [LockerController::class, 'index']);
            Route::post('/gate/deliveries/{delivery}/locker-assign', [LockerController::class, 'assign'])->middleware(EnsureIdempotency::class);
        });

        // Badge-verified handover: throttle.badge-verify, uniform-time, IDEMPOTENT.
        Route::post('/gate/deliveries/{delivery}/handover', [GateDeliveryController::class, 'handover'])
            ->middleware(['throttle:throttle.badge-verify', EnsureIdempotency::class]);

        // SCAFFOLD badge-gated locker release: throttle.badge-verify, IDEMPOTENT.
        Route::post('/gate/deliveries/lockers/{locker}/release', [LockerController::class, 'release'])
            ->middleware(['throttle:throttle.badge-verify', EnsureIdempotency::class]);
    });

// Saved vendors are NO-TENANT (/me group), owner-only. No X-Estate-Id required.
Route::prefix('api/v1')
    ->middleware(['auth:sanctum', EnsureTokenAbilities::class.':full', 'throttle:throttle.default'])
    ->group(function () {
        Route::get('/me/saved-vendors', [SavedVendorController::class, 'index']);
        Route::post('/me/saved-vendors', [SavedVendorController::class, 'store']);
        Route::patch('/me/saved-vendors/{vendor}', [SavedVendorController::class, 'update']);
        Route::delete('/me/saved-vendors/{vendor}', [SavedVendorController::class, 'destroy']);
    });

// Short-TTL signed proof-photo media (SECURITY.md 10.7). The signature authorizes;
// still behind auth:sanctum.
Route::prefix('api/v1')->middleware(['auth:sanctum', 'signed'])->group(function () {
    Route::get('/media/deliveries/{delivery}/proof', [MediaController::class, 'proof'])->name('deliveries.proof');
});
