<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Core\Http\Middleware\RequireStepUp;
use App\Modules\Identity\Http\Controllers\AuditLogController;
use App\Modules\Identity\Http\Controllers\BuildingController;
use App\Modules\Identity\Http\Controllers\EstateRoleController;
use App\Modules\Identity\Http\Controllers\InvitationController;
use App\Modules\Identity\Http\Controllers\MemberController;
use App\Modules\Identity\Http\Controllers\MoveFlowController;
use App\Modules\Identity\Http\Controllers\OccupancyController;
use App\Modules\Identity\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

/*
 * Identity module API routes (identity.md). All tenant-scoped: X-Estate-Id +
 * ResolveEstate membership check + BelongsToEstate global scope. A restricted
 * stayer token is rejected here (EnsureTokenAbilities:full).
 */
Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:throttle.default'])
    ->group(function () {
        // Buildings
        Route::get('/buildings', [BuildingController::class, 'index']);
        Route::post('/buildings', [BuildingController::class, 'store']);
        Route::get('/buildings/{building}', [BuildingController::class, 'show']);
        Route::patch('/buildings/{building}', [BuildingController::class, 'update']);
        Route::delete('/buildings/{building}', [BuildingController::class, 'destroy']);

        // Units
        Route::get('/units', [UnitController::class, 'index']);
        Route::post('/units', [UnitController::class, 'store']);
        Route::get('/units/{unit}', [UnitController::class, 'show']);
        Route::patch('/units/{unit}', [UnitController::class, 'update']);
        Route::delete('/units/{unit}', [UnitController::class, 'destroy']);

        // Occupancies
        Route::post('/units/{unit}/occupancies', [OccupancyController::class, 'store']);
        Route::get('/units/{unit}/occupancies', [OccupancyController::class, 'indexForUnit']);
        Route::get('/people/{user}/occupancies', [OccupancyController::class, 'indexForUser']);
        Route::get('/occupancies/{occupancy}', [OccupancyController::class, 'show']);
        Route::patch('/occupancies/{occupancy}', [OccupancyController::class, 'update']);
        Route::post('/occupancies/{occupancy}/close', [OccupancyController::class, 'close']);

        // Move flows
        Route::post('/occupancies/{occupancy}/move-flows', [MoveFlowController::class, 'store']);
        Route::get('/move-flows/{flow}', [MoveFlowController::class, 'show']);
        Route::post('/move-flows/{flow}/steps/{step}', [MoveFlowController::class, 'advance']);

        // Invitations
        Route::get('/invitations', [InvitationController::class, 'index']);
        Route::post('/invitations', [InvitationController::class, 'store']);
        Route::post('/invitations/{invitation}/resend', [InvitationController::class, 'resend']);
        Route::post('/invitations/{invitation}/revoke', [InvitationController::class, 'revoke']);

        // Household members and domestic staff
        Route::post('/occupancies/{occupancy}/members', [MemberController::class, 'store']);
        Route::get('/occupancies/{occupancy}/members', [MemberController::class, 'index']);
        Route::delete('/occupancies/{occupancy}/members/{member}', [MemberController::class, 'destroy']);

        // Audit log (admin read)
        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show']);

        // Estate role grants (step-up gated + audited)
        Route::get('/estates/current/members/{user}/roles', [EstateRoleController::class, 'index']);
        Route::post('/estates/current/members/{user}/roles', [EstateRoleController::class, 'grant'])->middleware(RequireStepUp::class);
        Route::delete('/estates/current/members/{user}/roles/{role}', [EstateRoleController::class, 'revoke'])->middleware(RequireStepUp::class);
    });
