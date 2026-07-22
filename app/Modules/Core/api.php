<?php

use App\Http\Middleware\ResolveEstate;
use App\Modules\Core\Automation\ActionRegistry;
use App\Modules\Core\Http\Controllers\ApprovalController;
use App\Modules\Core\Http\Controllers\AuthController;
use App\Modules\Core\Http\Controllers\AutomationRuleController;
use App\Modules\Core\Http\Controllers\DataSubjectController;
use App\Modules\Core\Http\Controllers\DeviceController;
use App\Modules\Core\Http\Controllers\MeController;
use App\Modules\Core\Http\Controllers\NdprController;
use App\Modules\Core\Http\Controllers\NotificationController;
use App\Modules\Core\Http\Controllers\SessionController;
use App\Modules\Core\Http\Controllers\TwoFactorController;
use App\Modules\Core\Http\Controllers\UploadController;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Core\Http\Middleware\RequireStepUp;
use App\Modules\Core\Models\Approval;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\AutomationRule;
use App\Modules\Core\Models\DeletionRequest;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\PersonalAccessToken;
use App\Modules\Core\Models\Plan;
use App\Modules\Core\Policies\ApprovalPolicy;
use App\Modules\Core\Policies\AutomationRulePolicy;
use App\Modules\Core\Policies\DataSubjectPolicy;
use App\Modules\Core\Services\Contracts\BreachChecker;
use App\Modules\Core\Services\LocalBreachChecker;
use App\Modules\HQ\Policies\HqEstatePolicy;
use App\Modules\HQ\Policies\HqPlanPolicy;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Invitation;
use App\Modules\Identity\Models\MoveFlow;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Identity\Policies\AuditLogPolicy;
use App\Modules\Identity\Policies\BuildingPolicy;
use App\Modules\Identity\Policies\InvitationPolicy;
use App\Modules\Identity\Policies\MoveFlowPolicy;
use App\Modules\Identity\Policies\OccupancyPolicy;
use App\Modules\Identity\Policies\UnitPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

/*
 * Core module bootstrap + API routes (core.md). This file loads during boot via
 * ModuleServiceProvider, so container bindings, the Sanctum token model, named
 * rate limiters, and policy maps are all registered here without touching the
 * orchestrator-owned providers.
 */

// --- Container bindings -----------------------------------------------------
Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
app()->bind(BreachChecker::class, LocalBreachChecker::class);
app()->singleton(ActionRegistry::class);

// Tenant safety: ResolveEstate must bind the TenantContext BEFORE route-model
// binding runs, otherwise SubstituteBindings resolves a tenant model with no
// estate scope and a cross-estate id leaks (isolation law, PLAYBOOK 4.7). We
// insert ResolveEstate immediately before SubstituteBindings in the priority
// list; it still runs after auth:sanctum so the membership check has a user.
app(Kernel::class)->addToMiddlewarePriorityBefore(
    SubstituteBindings::class,
    ResolveEstate::class,
);

// Pin the runtime hash driver to Argon2id (SECURITY.md 4.1) so the User model's
// `hashed` cast and PasswordHasher agree. Cost params drop under testing for
// speed. The orchestrator is asked to persist this in config/hashing.php
// (docs/qa/REQUESTS.md); until then this runtime pin is authoritative.
config([
    'hashing.driver' => 'argon2id',
    'hashing.argon' => app()->environment('testing')
        ? ['memory' => 8192, 'time' => 1, 'threads' => 1, 'verify' => true]
        : ['memory' => 65536, 'time' => 4, 'threads' => 1, 'verify' => true],
]);

// --- Named throttle classes (SECURITY.md Section 2, ratified limits) --------
RateLimiter::for('throttle.auth', fn ($request) => [
    Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
    Limit::perMinute(10)->by($request->ip()),
]);
RateLimiter::for('throttle.otp', fn ($request) => [
    Limit::perMinutes(15, 3)->by(strtolower((string) $request->input('email'))),
    Limit::perMinutes(15, 5)->by($request->ip()),
]);
RateLimiter::for('throttle.badge-verify', fn ($request) => Limit::perMinute(30)->by($request->ip()));
RateLimiter::for('throttle.credential-reveal', fn ($request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
RateLimiter::for('throttle.payments', fn ($request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
RateLimiter::for('throttle.default', fn ($request) => Limit::perMinute(120)->by(
    ($request->user()?->id ?: $request->ip()).'|'.($request->header('X-Estate-Id') ?? '')
));

// --- Policy map (module models resolve to their policies) -------------------
Gate::policy(Estate::class, HqEstatePolicy::class);
Gate::policy(Plan::class, HqPlanPolicy::class);
Gate::policy(AutomationRule::class, AutomationRulePolicy::class);
Gate::policy(Approval::class, ApprovalPolicy::class);
Gate::policy(DeletionRequest::class, DataSubjectPolicy::class);
Gate::policy(Building::class, BuildingPolicy::class);
Gate::policy(Unit::class, UnitPolicy::class);
Gate::policy(UnitOccupancy::class, OccupancyPolicy::class);
Gate::policy(MoveFlow::class, MoveFlowPolicy::class);
Gate::policy(Invitation::class, InvitationPolicy::class);
Gate::policy(AuditLog::class, AuditLogPolicy::class);

// ===========================================================================
// Auth (NO-TENANT). PUBLIC entries are guarded by throttle + token semantics.
// ===========================================================================
Route::prefix('api/v1')->group(function () {
    Route::post('/auth/register-invite', [AuthController::class, 'registerInvite'])->middleware('throttle:throttle.auth');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:throttle.auth');
    Route::post('/auth/otp/request', [AuthController::class, 'otpRequest'])->middleware('throttle:throttle.otp');
    Route::post('/auth/otp/verify', [AuthController::class, 'otpVerify'])->middleware('throttle:throttle.otp');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/step-up', [AuthController::class, 'stepUp'])->middleware('throttle:throttle.auth');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('throttle:throttle.default');
    });
});

// ===========================================================================
// Me + platform primitives (authenticated, NO-TENANT).
// ===========================================================================
Route::prefix('api/v1')->middleware(['auth:sanctum', 'throttle:throttle.default'])->group(function () {
    Route::get('/me', [MeController::class, 'show']);
    Route::get('/me/estates', [MeController::class, 'estates']);
    Route::get('/me/occupancies', [MeController::class, 'occupancies']);

    // Uploads accept any authenticated token; a restricted stayer token is
    // confined to the stayer_id/selfie scopes inside the controller (B5 /stay/*
    // identity capture). Full-token scopes (message, avatar, ...) reject a
    // stayer token there.
    Route::post('/uploads', [UploadController::class, 'store']);

    // Full-token surfaces (a restricted stayer token is rejected at 403).
    Route::middleware(EnsureTokenAbilities::class.':full')->group(function () {
        Route::get('/me/notification-preferences', [MeController::class, 'notificationPreferences']);
        Route::put('/me/notification-preferences', [MeController::class, 'updateNotificationPreferences']);

        Route::get('/me/devices', [DeviceController::class, 'index']);
        Route::post('/me/devices', [DeviceController::class, 'store']);
        Route::delete('/me/devices/{device}', [DeviceController::class, 'destroy']);

        Route::get('/me/notifications', [NotificationController::class, 'index']);
        Route::get('/me/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/me/notifications/{notification}/read', [NotificationController::class, 'markRead']);
        Route::post('/me/notifications/read-all', [NotificationController::class, 'markAllRead']);

        Route::get('/me/sessions', [SessionController::class, 'index']);
        Route::delete('/me/sessions/{session}', [SessionController::class, 'revoke']);

        Route::post('/me/2fa/enroll', [TwoFactorController::class, 'enroll'])->middleware('throttle:throttle.auth');
        Route::post('/me/2fa/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:throttle.auth');
        Route::post('/me/2fa/disable', [TwoFactorController::class, 'disable'])->middleware([RequireStepUp::class, 'throttle:throttle.auth']);
        Route::post('/me/2fa/recovery-codes/regenerate', [TwoFactorController::class, 'regenerateRecoveryCodes'])->middleware([RequireStepUp::class, 'throttle:throttle.auth']);

        Route::post('/me/data-export', [NdprController::class, 'createExport'])->middleware([RequireStepUp::class, 'throttle:throttle.auth']);
        Route::get('/me/data-export', [NdprController::class, 'showExport']);
        Route::post('/me/deletion-request', [NdprController::class, 'deletionRequest'])->middleware([RequireStepUp::class, 'throttle:throttle.auth']);
    });
});

// ===========================================================================
// Automation Core console surfaces (tenant-scoped). Contract addition filed in
// docs/qa/REQUESTS.md (the frozen contract lists the events, not these routes).
// ===========================================================================
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:throttle.default'])->group(function () {
    Route::get('/automation-rules', [AutomationRuleController::class, 'index']);
    Route::post('/automation-rules', [AutomationRuleController::class, 'store']);
    Route::get('/automation-rules/{rule}', [AutomationRuleController::class, 'show']);
    Route::patch('/automation-rules/{rule}', [AutomationRuleController::class, 'update']);
    Route::delete('/automation-rules/{rule}', [AutomationRuleController::class, 'destroy']);

    Route::get('/approvals', [ApprovalController::class, 'index']);
    Route::post('/approvals/{approval}/approve', [ApprovalController::class, 'approve']);
    Route::post('/approvals/{approval}/deny', [ApprovalController::class, 'deny']);

    // NDPR admin anonymization (tenant-scoped, step-up on anonymize).
    Route::get('/deletion-requests', [DataSubjectController::class, 'index']);
    Route::post('/deletion-requests/{request_row}/anonymize', [DataSubjectController::class, 'anonymize'])->middleware(RequireStepUp::class);
});
