<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Payments\Http\Middleware\EnsureIdempotency;
use App\Modules\Shortlet\Http\Controllers\BookingController;
use App\Modules\Shortlet\Http\Controllers\ShortletListingController;
use App\Modules\Shortlet\Http\Controllers\StaySessionController;
use App\Modules\Shortlet\Support\B5Bootstrap;
use Illuminate\Support\Facades\Route;

/*
 * M10 Shortlet API (shortlet.md). Every route names a Policy (enforced in the
 * controller) and a throttle class. Tenant routes carry auth:sanctum + estate.
 * IDEMPOTENT mutations carry EnsureIdempotency; check-in runs under
 * throttle.credential-reveal.
 */
B5Bootstrap::boot();

Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate'])->group(function () {

    // Full-token boundary (CONVENTIONS.md, SECURITY.md 6.4): management/booking
    // surfaces reject a restricted stayer-OTP token. The /stay/* group below is
    // the stayer surface and is intentionally NOT guarded here.
    Route::middleware([EnsureTokenAbilities::class.':full', 'throttle:default'])->group(function () {
        // Listings.
        Route::get('/shortlet/listings', [ShortletListingController::class, 'index']);
        Route::post('/shortlet/listings', [ShortletListingController::class, 'store']);
        Route::get('/shortlet/listings/{id}', [ShortletListingController::class, 'show']);
        Route::patch('/shortlet/listings/{id}', [ShortletListingController::class, 'update']);
        Route::post('/shortlet/listings/{id}/submit', [ShortletListingController::class, 'submit']);
        Route::post('/shortlet/listings/{id}/approve', [ShortletListingController::class, 'approve']);
        Route::post('/shortlet/listings/{id}/reject', [ShortletListingController::class, 'reject']);
        Route::get('/shortlet/listings/{id}/rates', [ShortletListingController::class, 'rates']);
        Route::put('/shortlet/listings/{id}/rates', [ShortletListingController::class, 'setRates']);

        // Bookings.
        Route::get('/shortlet/bookings', [BookingController::class, 'index']);
        Route::post('/shortlet/bookings', [BookingController::class, 'store'])->middleware(EnsureIdempotency::class);
        Route::get('/shortlet/bookings/{id}', [BookingController::class, 'show']);
        Route::post('/shortlet/bookings/{id}/checkout', [BookingController::class, 'checkout'])->middleware(EnsureIdempotency::class);
        Route::post('/shortlet/bookings/{id}/cancel', [BookingController::class, 'cancel']);
        Route::get('/shortlet/bookings/{id}/identity', [BookingController::class, 'identity']);
        Route::post('/shortlet/bookings/{id}/verify', [BookingController::class, 'verify']);
    });

    // Check-in provisions credentials: credential-reveal throttle + idempotent.
    // Full-token only (host/manager action, not a stayer surface).
    Route::middleware([EnsureTokenAbilities::class.':full', 'throttle:credential-reveal'])->group(function () {
        Route::post('/shortlet/bookings/{id}/check-in', [BookingController::class, 'checkIn'])->middleware(EnsureIdempotency::class);
    });

    // Stayer scope: OTP token, booking-window scoped. The controller asserts the
    // token's stay:{occupancy_id} ability matches the path booking (SEC-P2-05).
    Route::middleware('throttle:default')->group(function () {
        Route::get('/stay/{id}', [StaySessionController::class, 'show']);
        Route::post('/stay/{id}/identity', [StaySessionController::class, 'submitIdentity']);
        Route::get('/stay/{id}/house-rules', [StaySessionController::class, 'houseRules']);
        Route::post('/stay/{id}/house-rules/accept', [StaySessionController::class, 'acceptRules']);
    });
});
