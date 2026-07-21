<?php

use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

/*
 * Orchestrator-owned shared API routes (loader lines only; modules register
 * their own api.php via ModuleServiceProvider). Builders never edit this file.
 */

// Marketing waitlist (PUBLIC, honeypot in controller, framework throttle).
Route::post('/v1/leads', [LeadController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('leads.store');
