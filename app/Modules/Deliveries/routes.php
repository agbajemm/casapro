<?php

use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * M15 web pages (Inertia). Loaded by ModuleServiceProvider under the web group.
 * Access control and data load happen through the tenant-scoped /api/v1 endpoints;
 * these routes only mount the React screens and pass a best-effort estate context.
 * The Gate Station delivery panel mounts inside the B3-owned /console/gate shell
 * (REQUESTS filed); B10 ships only the panel component.
 */

Route::middleware(['web', 'auth'])->group(function () {
    // Resident deliveries.
    Route::get('/deliveries', function (Request $request) {
        $user = $request->user();
        $estate = $user->estates()->wherePivot('status', 'active')->first();
        $occupancy = UnitOccupancy::withoutEstateScope()
            ->where('user_id', $user->id)->where('status', 'active')->first();

        return Inertia::render('Deliveries/Resident', [
            'estateId' => $estate?->id,
            'unitId' => $occupancy?->unit_id,
        ]);
    })->name('deliveries.resident');

    // Manager delivery board.
    Route::get('/console/deliveries', function (Request $request) {
        $estate = $request->user()->estates()->wherePivot('status', 'active')->first();

        return Inertia::render('Deliveries/Console', ['estateId' => $estate?->id]);
    })->name('deliveries.console');
});
