<?php

use App\Modules\Deposits\Http\Controllers\DeductionController;
use App\Modules\Deposits\Http\Controllers\DepositController;
use App\Modules\Deposits\Http\Controllers\InspectionController;
use App\Modules\Deposits\Http\Controllers\RefundController;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Payments\Http\Middleware\EnsureIdempotency;
use App\Modules\Shortlet\Support\B5Bootstrap;
use Illuminate\Support\Facades\Route;

/*
 * M11 Deposits + Inspections API (deposits.md). Collect and refund reuse the M4
 * payment rails and are IDEMPOTENT; refunds are step-up gated (enforced in the
 * controller). Every route names a Policy and a throttle class.
 */
B5Bootstrap::boot();

// Full-token boundary (CONVENTIONS.md, SECURITY.md 6.4): a restricted stayer-OTP
// token is rejected at the ability layer on the deposits and inspections surfaces.
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full'])->group(function () {

    Route::middleware('throttle:default')->group(function () {
        Route::get('/deposits', [DepositController::class, 'index']);
        Route::post('/deposits', [DepositController::class, 'store']);
        Route::get('/deposits/{id}', [DepositController::class, 'show']);
        Route::post('/deposits/{id}/hold', [DepositController::class, 'hold']);
        Route::get('/deposits/{id}/statement', [DepositController::class, 'statement']);
        Route::get('/deposits/{id}/disputes', [DepositController::class, 'disputes']);
        Route::post('/deposits/{id}/disputes', [DepositController::class, 'storeDispute']);

        // Deductions: IDEMPOTENT create so a double-submit cannot post two.
        Route::post('/deposits/{id}/deductions', [DeductionController::class, 'store'])->middleware(EnsureIdempotency::class);
        Route::delete('/deposits/{id}/deductions/{deductionId}', [DeductionController::class, 'destroy']);

        // Inspections.
        Route::get('/inspections', [InspectionController::class, 'index']);
        Route::post('/inspections', [InspectionController::class, 'store']);
        Route::get('/inspections/{id}', [InspectionController::class, 'show']);
        Route::post('/inspections/{id}/photos', [InspectionController::class, 'addPhotos']);
        Route::post('/inspections/{id}/complete', [InspectionController::class, 'complete']);
    });

    // Collect + refund on the money rails: throttle.payments + IDEMPOTENT.
    Route::middleware('throttle:payments')->group(function () {
        Route::post('/deposits/{id}/collect', [DepositController::class, 'collect'])->middleware(EnsureIdempotency::class);
        Route::post('/deposits/{id}/refund', [RefundController::class, 'store'])->middleware(EnsureIdempotency::class);
    });

    // Inspection report request hits the AI comparator: throttle.ai, degradable.
    Route::middleware('throttle:ai')->group(function () {
        Route::post('/inspections/{id}/report', [InspectionController::class, 'report']);
    });
});
