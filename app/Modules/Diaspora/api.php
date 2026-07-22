<?php

use App\Modules\Diaspora\Http\Controllers\OwnerDashboardController;
use App\Modules\Diaspora\Http\Controllers\OwnerReportController;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Shortlet\Support\B5Bootstrap;
use Illuminate\Support\Facades\Route;

/*
 * M12 Diaspora Owner Suite API (diaspora.md). Read-only aggregations scoped to
 * units the caller holds an active owner occupancy on (IDOR primary risk). Every
 * route names a Policy and a throttle class.
 */
B5Bootstrap::boot();

// Full-token boundary (CONVENTIONS.md, SECURITY.md 6.4): the owner suite rejects
// a restricted stayer-OTP token at the ability layer.
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:default'])->group(function () {
    Route::get('/owner/units', [OwnerDashboardController::class, 'units']);
    Route::get('/owner/units/{unit}/dashboard', [OwnerDashboardController::class, 'dashboard']);
    Route::get('/owner/units/{unit}/tickets', [OwnerDashboardController::class, 'tickets']);
    Route::get('/owner/units/{unit}/inspections', [OwnerDashboardController::class, 'inspections']);
    Route::get('/owner/units/{unit}/snapshots', [OwnerDashboardController::class, 'snapshots']);

    Route::get('/owner/reports', [OwnerReportController::class, 'index']);
    Route::get('/owner/reports/{id}', [OwnerReportController::class, 'show']);
});
