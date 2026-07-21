<?php

use App\Modules\Tours\Http\Controllers\TourWebController;
use Illuminate\Support\Facades\Route;

/*
 * M13 Tours web page (Inertia). Loaded by ModuleServiceProvider under the web
 * group. PUBLIC + NO-TENANT: the estate resolves from the slug and only a
 * published tour page renders (404 otherwise). The tour request form and the
 * B6 concierge post to the tenant-agnostic /api/v1/tour/{slug}/* endpoints.
 */

Route::middleware('web')->group(function () {
    Route::get('/tour/{slug}', [TourWebController::class, 'page'])->name('tour.public');
});
