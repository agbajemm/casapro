<?php

use App\Modules\AI\Http\Controllers\AiConversationController;
use App\Modules\AI\Http\Controllers\AiMessageController;
use App\Modules\AI\Http\Controllers\AiStatusController;
use App\Modules\AI\Http\Controllers\TourConciergeController;
use App\Modules\AI\Providers\AiServiceProvider;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use Illuminate\Support\Facades\Route;

/*
 * CasaPro Intelligence API (docs/api/ai.md, tours.md). Owned by B6. The module
 * service provider is registered here so bindings, policies and the throttle.ai
 * limiter load without touching bootstrap/providers.php (orchestrator-owned).
 */
app()->register(AiServiceProvider::class);

// Authenticated concierge and manager_copilot surfaces (Bearer + X-Estate-Id).
// Full-token boundary (CONVENTIONS.md, SECURITY.md 6.4): a restricted stayer-OTP
// token 403s on /ai/* (token-budget + prompt-injection surface). The public tour
// concierge below is session-tokened and stays open.
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full'])->group(function () {
    Route::get('/ai/status', [AiStatusController::class, 'show'])->middleware('throttle:default');

    Route::get('/ai/conversations', [AiConversationController::class, 'index'])->middleware('throttle:default');
    Route::post('/ai/conversations', [AiConversationController::class, 'store'])->middleware('throttle:default');
    Route::get('/ai/conversations/{conversation}', [AiConversationController::class, 'show'])->middleware('throttle:default');

    Route::post('/ai/conversations/{conversation}/messages', [AiMessageController::class, 'store'])->middleware('throttle:ai');
});

// Public tour concierge (session-tokened, estate resolved from slug, no tenant tools).
Route::prefix('api/v1')->group(function () {
    Route::post('/tour/{estateSlug}/concierge', [TourConciergeController::class, 'start'])->middleware('throttle:public-tour');
    Route::post('/tour/{estateSlug}/concierge/{conversation}/messages', [TourConciergeController::class, 'message'])->middleware('throttle:ai');
});
