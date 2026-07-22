<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Payments\Http\Middleware\EnsureIdempotency;
use App\Modules\Payments\Support\ModuleBootstrap;
use App\Modules\Utilities\Http\Controllers\ConsumptionController;
use App\Modules\Utilities\Http\Controllers\MeterController;
use App\Modules\Utilities\Http\Controllers\MeterReadingController;
use App\Modules\Utilities\Http\Controllers\MeterSnapController;
use App\Modules\Utilities\Http\Controllers\VendController;
use Illuminate\Support\Facades\Route;

/*
 * M5 Utilities and Metering API (utilities.md). Vends are IDEMPOTENT and
 * throttle:payments (server-priced, on the PaymentDriver rails); Meter Snap is
 * throttle:ai and degrades to a designed disabled state without an AI key.
 */
ModuleBootstrap::boot();

// Full-token boundary (CONVENTIONS.md, SECURITY.md 6.4): a restricted stayer-OTP
// token is rejected before Policy on every metering surface (/me/vends, etc).
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full'])->group(function () {

    Route::middleware('throttle:default')->group(function () {
        // --- Meter registry ---
        Route::get('/meters', [MeterController::class, 'index']);
        Route::post('/meters', [MeterController::class, 'store']);
        Route::get('/me/meters', [MeterController::class, 'own']);

        // --- Readings and CSV import (two-step) ---
        Route::post('/meters/readings/import', [MeterReadingController::class, 'importPreview']);
        Route::post('/meters/readings/import/commit', [MeterReadingController::class, 'importCommit']);

        Route::get('/meters/{id}', [MeterController::class, 'show']);
        Route::patch('/meters/{id}', [MeterController::class, 'update']);
        Route::get('/meters/{id}/readings', [MeterReadingController::class, 'index']);
        Route::post('/meters/{id}/readings', [MeterReadingController::class, 'store']);
        Route::get('/meters/{id}/alert-threshold', [MeterController::class, 'alertThreshold']);
        Route::put('/meters/{id}/alert-threshold', [MeterController::class, 'setAlertThreshold']);

        // --- Vend history and consumption ---
        Route::get('/meters/{id}/vends', [VendController::class, 'index']);
        Route::get('/me/vends', [VendController::class, 'own']);
        Route::get('/utilities/consumption', [ConsumptionController::class, 'index']);
        Route::get('/me/consumption', [ConsumptionController::class, 'own']);

        // --- Meter Snap review status ---
        Route::get('/meters/snaps/{id}', [MeterSnapController::class, 'show']);
    });

    // --- Prepaid vend: IDEMPOTENT, server-priced, on the money rails ---
    Route::post('/meters/{id}/vend', [VendController::class, 'store'])
        ->middleware(['throttle:payments', EnsureIdempotency::class]);

    // --- Meter Snap submission: AI throttle, degradable seam ---
    Route::post('/meters/{id}/snap', [MeterSnapController::class, 'store'])
        ->middleware('throttle:ai');
});
