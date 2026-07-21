<?php

use App\Modules\Badge\Http\Controllers\PublicVerifyController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * Public badge verification (badge.md 2.2). PUBLIC, NO-TENANT, absolute path (NOT
 * under /api/v1). The HMAC-signed token is the authorization. Rate-limited by
 * throttle.badge-verify, uniform-time, first-name-only, INVALID -> 404.
 */
Route::middleware('throttle:throttle.badge-verify')->group(function () {
    // Order matters: the .json and /photo variants precede the catch-all token.
    Route::get('/v/{token}.json', [PublicVerifyController::class, 'json'])->name('badge.verify.json');
    Route::get('/v/{token}/photo', [PublicVerifyController::class, 'photo'])->name('badge.verify.photo');
    Route::get('/v/{token}', [PublicVerifyController::class, 'page'])->name('badge.verify');
});

// Resident badge screen (authenticated). Data loads via NO-TENANT /api/v1/me/badge.
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/badge', fn () => Inertia::render('Badge/Show'))->name('badge.show');
});
