<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Core\Http\Middleware\RequireStepUp;
use App\Modules\Payments\Http\Controllers\CheckoutController;
use App\Modules\Payments\Http\Controllers\PaymentController;
use App\Modules\Payments\Http\Controllers\RefundController;
use App\Modules\Payments\Http\Controllers\VirtualAccountController;
use App\Modules\Payments\Http\Controllers\WebhookController;
use App\Modules\Payments\Http\Middleware\EnsureIdempotency;
use App\Modules\Payments\Support\ModuleBootstrap;
use Illuminate\Support\Facades\Route;

/*
 * Payments API (billing.md). Money mutations are IDEMPOTENT (EnsureIdempotency)
 * and throttle:payments; refunds add step-up. The webhook is PUBLIC NO-TENANT and
 * signature-verified inside the controller before anything is processed.
 */
ModuleBootstrap::boot();

// PUBLIC NO-TENANT webhook: no auth, no estate. HMAC verified in the controller.
Route::prefix('api/v1')->middleware('throttle:payments')->group(function () {
    Route::post('/webhooks/paystack', WebhookController::class);
});

// Full-token boundary (CONVENTIONS.md, SECURITY.md 6.4): the webhook above stays
// PUBLIC; every authed payment surface rejects a restricted stayer-OTP token.
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full'])->group(function () {

    // --- Virtual account (DVA) ---
    Route::post('/units/{unit}/virtual-account', [VirtualAccountController::class, 'provision'])
        ->middleware(['throttle:payments', EnsureIdempotency::class]);
    Route::get('/units/{unit}/virtual-account', [VirtualAccountController::class, 'show'])
        ->middleware('throttle:default');

    // --- Checkout (card/transfer) ---
    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->middleware(['throttle:payments', EnsureIdempotency::class]);

    // --- Refund (approval gate + step-up + idempotent) ---
    Route::post('/payments/{id}/refund', [RefundController::class, 'store'])
        ->middleware(['throttle:payments', RequireStepUp::class, EnsureIdempotency::class]);

    // --- Exceptions-first reconciliation queue (Match/Reject) ---
    Route::middleware('throttle:default')->group(function () {
        Route::get('/billing/reconciliation', [PaymentController::class, 'reconciliation']);
        Route::post('/payments/{id}/match', [PaymentController::class, 'match']);
        Route::post('/payments/{id}/reject', [PaymentController::class, 'reject']);
    });
});
