<?php

use App\Modules\Billing\Http\Controllers\BillingCycleController;
use App\Modules\Billing\Http\Controllers\BillingPlanController;
use App\Modules\Billing\Http\Controllers\DownloadController;
use App\Modules\Billing\Http\Controllers\DunningController;
use App\Modules\Billing\Http\Controllers\InvoiceController;
use App\Modules\Billing\Http\Controllers\LevyController;
use App\Modules\Billing\Http\Controllers\PayoutAccountController;
use App\Modules\Billing\Http\Controllers\PenaltyRuleController;
use App\Modules\Billing\Http\Controllers\RentReminderController;
use App\Modules\Billing\Http\Controllers\WalletController;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Core\Http\Middleware\RequireStepUp;
use App\Modules\Payments\Http\Middleware\EnsureIdempotency;
use App\Modules\Payments\Support\ModuleBootstrap;
use Illuminate\Support\Facades\Route;

/*
 * M4 Billing and Collections API (billing.md). Every route names a Policy
 * (enforced in the controller) and a throttle class. Tenant routes carry
 * auth:sanctum + estate (ResolveEstate membership gate).
 */
ModuleBootstrap::boot();

// Full-token boundary (CONVENTIONS.md, SECURITY.md 6.4): a restricted stayer-OTP
// token is rejected at the ability layer before any Policy runs. This is the S1
// money surface (InvoiceController@own /me/invoices), so a stayer token 403s here.
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full'])->group(function () {

    // --- Plans and cycles (management) ---
    Route::middleware('throttle:default')->group(function () {
        Route::get('/billing/plans', [BillingPlanController::class, 'index']);
        Route::post('/billing/plans', [BillingPlanController::class, 'store']);
        Route::patch('/billing/plans/{id}', [BillingPlanController::class, 'update']);

        Route::get('/billing/cycles', [BillingCycleController::class, 'index']);
        Route::post('/billing/cycles', [BillingCycleController::class, 'store']);
        Route::post('/billing/cycles/{id}/generate', [BillingCycleController::class, 'generate']);

        // --- Invoices ---
        Route::get('/invoices', [InvoiceController::class, 'index']);
        Route::get('/me/invoices', [InvoiceController::class, 'own']);
        Route::get('/invoices/{id}', [InvoiceController::class, 'show']);
        Route::get('/invoices/{id}/receipt', [InvoiceController::class, 'receipt']);

        // --- Levies and pledges ---
        Route::get('/levies', [LevyController::class, 'index']);
        Route::post('/levies', [LevyController::class, 'store']);
        Route::get('/levies/{id}', [LevyController::class, 'show']);
        Route::get('/levies/{id}/pledges', [LevyController::class, 'pledges']);
        Route::post('/levies/{id}/pledges', [LevyController::class, 'pledge']);

        // --- Wallets (double-entry reads) ---
        Route::get('/wallets/{unit}', [WalletController::class, 'show']);
        Route::get('/wallets/{unit}/entries', [WalletController::class, 'entries']);

        // --- Arrears, penalties, rent reminders ---
        Route::get('/units/{unit}/arrears', [InvoiceController::class, 'arrears']);
        Route::get('/billing/penalty-rules', [PenaltyRuleController::class, 'index']);
        Route::get('/occupancies/{id}/rent-reminder', [RentReminderController::class, 'show']);
        Route::put('/occupancies/{id}/rent-reminder', [RentReminderController::class, 'update']);

        // --- Dunning ladder ---
        Route::get('/dunning/drafts', [DunningController::class, 'drafts']);
        Route::post('/dunning', [DunningController::class, 'storeManual']);
        Route::post('/dunning/{id}/approve', [DunningController::class, 'approve']);
        Route::post('/dunning/{id}/send', [DunningController::class, 'send']);

        // --- Payout accounts: read (masked) ---
        Route::get('/payout-accounts', [PayoutAccountController::class, 'index']);
        Route::get('/payout-accounts/{id}', [PayoutAccountController::class, 'show']);

        // --- Exports (step-up enforced in the controller) ---
        Route::get('/billing/exports/invoices', [InvoiceController::class, 'export']);
        Route::get('/billing/exports/receipts', [InvoiceController::class, 'export']);
    });

    // --- Payout accounts: create/change (step-up + audited; create idempotent) ---
    Route::middleware(['throttle:payments', RequireStepUp::class])->group(function () {
        Route::post('/payout-accounts', [PayoutAccountController::class, 'store'])->middleware(EnsureIdempotency::class);
        Route::patch('/payout-accounts/{id}', [PayoutAccountController::class, 'update']);
    });
});

// Short-TTL signed export/receipt download (SECURITY.md 10). The signature is the
// authorization; still behind auth:sanctum.
Route::prefix('api/v1')->middleware(['auth:sanctum', 'signed'])->group(function () {
    Route::get('/billing/download', [DownloadController::class, 'show'])->name('billing.download');
});
