<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Shortlet\Support\B5Bootstrap;
use App\Modules\Tours\Http\Controllers\PublicTourController;
use App\Modules\Tours\Http\Controllers\TourManagerController;
use Illuminate\Support\Facades\Route;

/*
 * M13 Tours + Leasing API (tours.md). The public surface is NO-TENANT (estate
 * resolved from the page slug) and throttled on throttle.public-tour with a
 * honeypot silent-drop. The AI tour concierge (POST /tour/{slug}/concierge and
 * .../messages) is owned by B6 and coexists here without a path clash
 * (docs/qa/REQUESTS.md). Manager routes carry auth:sanctum + estate.
 */
B5Bootstrap::boot();

// Public, no auth: estate resolved from slug; only opted-in pages resolve.
Route::prefix('api/v1')->middleware('throttle:public-tour')->group(function () {
    Route::get('/tour/{estateSlug}', [PublicTourController::class, 'page']);
    Route::get('/tour/{estateSlug}/units', [PublicTourController::class, 'units']);
    Route::post('/tour/{estateSlug}/requests', [PublicTourController::class, 'storeRequest']);
});

// Manager scope (tenant, Bearer). The public tour surface above stays open;
// this manager group rejects a restricted stayer-OTP token (CONVENTIONS.md 6.4).
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:default'])->group(function () {
    Route::get('/tours/page', [TourManagerController::class, 'page']);
    Route::put('/tours/page', [TourManagerController::class, 'updatePage']);
    Route::post('/tours/units/{unit}/availability', [TourManagerController::class, 'setAvailability']);
    Route::get('/tours/slots', [TourManagerController::class, 'slots']);
    Route::put('/tours/slots', [TourManagerController::class, 'setSlots']);
    Route::get('/tours/requests', [TourManagerController::class, 'requests']);
    Route::get('/tours/requests/{id}', [TourManagerController::class, 'showRequest']);
    Route::post('/tours/requests/{id}/schedule', [TourManagerController::class, 'schedule']);
    Route::post('/tours/requests/{id}/decline', [TourManagerController::class, 'decline']);
});
