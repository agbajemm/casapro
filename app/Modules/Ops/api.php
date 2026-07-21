<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Ops\Http\Controllers\AssetController;
use App\Modules\Ops\Http\Controllers\AttendanceController;
use App\Modules\Ops\Http\Controllers\IncidentController;
use App\Modules\Ops\Http\Controllers\MaintenanceScheduleController;
use App\Modules\Ops\Http\Controllers\MusterController;
use App\Modules\Ops\Http\Controllers\ShiftController;
use App\Modules\Ops\Http\Controllers\SosController;
use App\Modules\Ops\Http\Controllers\StaffController;
use App\Modules\Ops\Http\Controllers\TicketController;
use App\Modules\Ops\Http\Controllers\VendorController;
use App\Modules\Ops\Support\ModuleBootstrap;
use Illuminate\Support\Facades\Route;

/*
 * M6 Operations API (ops.md). Every route names a Policy (enforced in the
 * controller) and rides throttle.default. Tenant routes carry the standard stack:
 * auth:sanctum + estate (ResolveEstate membership gate) + EnsureTokenAbilities:full
 * (restricted stayer tokens are rejected at 403 before any Policy runs).
 */
ModuleBootstrap::boot();

Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:throttle.default'])
    ->group(function () {

        // --- Tickets ---
        Route::get('/tickets', [TicketController::class, 'index']);
        Route::post('/tickets', [TicketController::class, 'store']);
        Route::get('/me/tickets', [TicketController::class, 'own']);
        Route::get('/tickets/{id}', [TicketController::class, 'show']);
        Route::post('/tickets/{id}/comments', [TicketController::class, 'comment']);
        Route::post('/tickets/{id}/assign', [TicketController::class, 'assign']);
        Route::post('/tickets/{id}/status', [TicketController::class, 'status']);
        Route::post('/tickets/{id}/rating', [TicketController::class, 'rating']);

        // --- Assets and maintenance ---
        Route::get('/assets', [AssetController::class, 'index']);
        Route::post('/assets', [AssetController::class, 'store']);
        Route::get('/assets/{id}', [AssetController::class, 'show']);
        Route::patch('/assets/{id}', [AssetController::class, 'update']);
        Route::delete('/assets/{id}', [AssetController::class, 'destroy']);
        Route::get('/assets/{id}/services', [AssetController::class, 'services']);
        Route::post('/assets/{id}/services', [AssetController::class, 'storeService']);

        Route::get('/maintenance-schedules', [MaintenanceScheduleController::class, 'index']);
        Route::post('/maintenance-schedules', [MaintenanceScheduleController::class, 'store']);
        Route::patch('/maintenance-schedules/{id}', [MaintenanceScheduleController::class, 'update']);

        // --- Staff, shifts, attendance ---
        Route::get('/staff', [StaffController::class, 'index']);
        Route::post('/staff', [StaffController::class, 'store']);
        Route::get('/staff/{id}', [StaffController::class, 'show']);
        Route::patch('/staff/{id}', [StaffController::class, 'update']);

        Route::get('/shifts', [ShiftController::class, 'index']);
        Route::post('/shifts', [ShiftController::class, 'store']);
        Route::post('/shifts/{id}/clock-in', [AttendanceController::class, 'clockIn']);
        Route::post('/shifts/{id}/clock-out', [AttendanceController::class, 'clockOut']);
        Route::get('/attendance/reports', [AttendanceController::class, 'reports']);

        // --- Vendors ---
        Route::get('/vendors', [VendorController::class, 'index']);
        Route::post('/vendors', [VendorController::class, 'store']);
        Route::get('/vendors/{id}', [VendorController::class, 'show']);
        Route::patch('/vendors/{id}', [VendorController::class, 'update']);
        Route::post('/vendors/{id}/documents', [VendorController::class, 'storeDocument']);
        Route::get('/vendors/{id}/documents', [VendorController::class, 'documents']);

        // --- Incidents, SOS, muster ---
        Route::get('/incidents', [IncidentController::class, 'index']);
        Route::post('/incidents', [IncidentController::class, 'store']);
        Route::get('/incidents/{id}', [IncidentController::class, 'show']);

        Route::get('/sos', [SosController::class, 'index']);
        Route::get('/sos/{id}', [SosController::class, 'show']);
        Route::post('/sos/{id}/acknowledge', [SosController::class, 'acknowledge']);
        Route::post('/sos/{id}/resolve', [SosController::class, 'resolve']);

        Route::post('/muster/start', [MusterController::class, 'start']);
        Route::get('/muster/{id}', [MusterController::class, 'show']);
        Route::post('/muster/{id}/check-in', [MusterController::class, 'checkIn']);
        Route::post('/muster/{id}/end', [MusterController::class, 'end']);
    });
