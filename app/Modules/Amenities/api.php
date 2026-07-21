<?php

use App\Modules\Amenities\Http\Controllers\AmenityController;
use App\Modules\Amenities\Http\Controllers\LiftBookingController;
use App\Modules\Amenities\Http\Controllers\LoadingBayController;
use App\Modules\Amenities\Http\Controllers\ReservationController;
use App\Modules\Amenities\Support\ModuleBootstrap;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Payments\Http\Middleware\EnsureIdempotency;
use Illuminate\Support\Facades\Route;

/*
 * M8 Amenities and Reservations API (amenities.md). Every route names a Policy
 * (enforced in the controller) and a throttle class. Paid bookings and money-moving
 * reschedules ride throttle.payments and are IDEMPOTENT (EnsureIdempotency). Tenant
 * routes carry the standard stack: auth:sanctum + estate (membership gate) +
 * EnsureTokenAbilities:full (restricted stayer tokens are rejected at 403).
 */
ModuleBootstrap::boot();

Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:throttle.default'])
    ->group(function () {

        // --- Amenity registry, rules, availability ---
        Route::get('/amenities', [AmenityController::class, 'index']);
        Route::post('/amenities', [AmenityController::class, 'store']);
        Route::get('/amenities/reports/usage', [AmenityController::class, 'usageReport']);
        Route::get('/amenities/{id}', [AmenityController::class, 'show']);
        Route::patch('/amenities/{id}', [AmenityController::class, 'update']);
        Route::get('/amenities/{id}/rules', [AmenityController::class, 'rules']);
        Route::put('/amenities/{id}/rules', [AmenityController::class, 'updateRules']);
        Route::get('/amenities/{id}/availability', [AmenityController::class, 'availability']);

        // --- Reservations ---
        Route::get('/reservations', [ReservationController::class, 'index']);
        Route::get('/me/reservations', [ReservationController::class, 'own']);
        Route::get('/reservations/{id}', [ReservationController::class, 'show']);
        Route::post('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);
        Route::post('/reservations/{id}/check-in', [ReservationController::class, 'checkIn']);

        // Paid bookings and money-moving reschedules: throttle.payments + IDEMPOTENT.
        Route::post('/amenities/{id}/bookings', [ReservationController::class, 'book'])
            ->middleware(['throttle:throttle.payments', EnsureIdempotency::class]);
        Route::post('/reservations/{id}/reschedule', [ReservationController::class, 'reschedule'])
            ->middleware(['throttle:throttle.payments', EnsureIdempotency::class]);

        // --- High-rise extras: lift bookings and loading bays ---
        Route::get('/lift-bookings', [LiftBookingController::class, 'index']);
        Route::post('/lift-bookings', [LiftBookingController::class, 'store']);
        Route::post('/lift-bookings/{id}/cancel', [LiftBookingController::class, 'cancel']);

        Route::get('/loading-bays', [LoadingBayController::class, 'index']);
        Route::post('/loading-bays', [LoadingBayController::class, 'store']);
        Route::post('/loading-bays/{id}/cancel', [LoadingBayController::class, 'cancel']);
    });
