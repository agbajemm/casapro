<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Core\Http\Middleware\RequireStepUp;
use App\Modules\HQ\Http\Controllers\AiUsageController;
use App\Modules\HQ\Http\Controllers\EstateController;
use App\Modules\HQ\Http\Controllers\FeatureController;
use App\Modules\HQ\Http\Controllers\ImpersonationController;
use App\Modules\HQ\Http\Controllers\MetricsController;
use App\Modules\HQ\Http\Controllers\PlanController;
use App\Modules\HQ\Http\Middleware\EnsureHqAdmin;
use Illuminate\Support\Facades\Route;

/*
 * HQ platform API routes (core.md 2.1). NO-TENANT: HQ never sends X-Estate-Id and
 * names the estate in the path. Every route requires an hq_admin token
 * (EnsureHqAdmin) and a full (non-stayer) token. {estate:id} binds by id.
 */
Route::prefix('api/v1/hq')
    ->middleware(['auth:sanctum', EnsureTokenAbilities::class.':full', EnsureHqAdmin::class, 'throttle:throttle.default'])
    ->group(function () {
        Route::get('/estates', [EstateController::class, 'index']);
        Route::post('/estates', [EstateController::class, 'store']);
        Route::get('/estates/{estate:id}', [EstateController::class, 'show']);
        Route::patch('/estates/{estate:id}', [EstateController::class, 'update']);
        Route::get('/estates/{estate:id}/onboarding', [EstateController::class, 'onboarding']);
        Route::put('/estates/{estate:id}/onboarding', [EstateController::class, 'advanceOnboarding']);
        Route::post('/estates/{estate:id}/admins', [EstateController::class, 'provisionAdmin']);

        Route::get('/plans', [PlanController::class, 'index']);
        Route::get('/estates/{estate:id}/plan', [PlanController::class, 'show']);
        Route::put('/estates/{estate:id}/plan', [PlanController::class, 'assign']);

        Route::get('/estates/{estate:id}/features', [FeatureController::class, 'show']);
        Route::put('/estates/{estate:id}/features', [FeatureController::class, 'update']);

        Route::get('/metrics', [MetricsController::class, 'global']);
        Route::get('/estates/{estate:id}/metrics', [MetricsController::class, 'forEstate']);

        Route::get('/ai-usage', [AiUsageController::class, 'global']);
        Route::get('/estates/{estate:id}/ai-usage', [AiUsageController::class, 'forEstate']);

        // Impersonation start is step-up gated (throttle.auth); stop is not.
        Route::post('/impersonation/start', [ImpersonationController::class, 'start'])
            ->middleware([RequireStepUp::class, 'throttle:throttle.auth']);
        Route::post('/impersonation/stop', [ImpersonationController::class, 'stop']);
    });
