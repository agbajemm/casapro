<?php

use App\Modules\Core\Http\Controllers\MeController;
use Illuminate\Support\Facades\Route;

/*
 * Core module API routes (PLAYBOOK Section 6).
 * /me endpoints are tenant-agnostic: they list the user's own estates and
 * occupancies so clients can pick an estate before sending X-Estate-Id.
 */
Route::prefix('api/v1')->middleware('auth:sanctum')->group(function () {
    Route::get('/me', [MeController::class, 'show']);
    Route::get('/me/estates', [MeController::class, 'estates']);
    Route::get('/me/occupancies', [MeController::class, 'occupancies']);
});
