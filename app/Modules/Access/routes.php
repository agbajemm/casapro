<?php

use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * M2 web pages (Inertia). Loaded by ModuleServiceProvider under the web group.
 * Access control and data load happen through the tenant-scoped /api/v1 endpoints;
 * these routes only mount the React screens and pass a best-effort estate context.
 */

Route::middleware(['web', 'auth'])->group(function () {
    // Gate Station console surface (SYNTHESIS 2.4, opaque gate theme).
    Route::get('/console/gate', function (Request $request) {
        $estate = $request->user()->estates()->wherePivot('status', 'active')->first();

        return Inertia::render('Gate/Station', ['estateId' => $estate?->id]);
    })->name('gate.station');

    // Resident visitor codes.
    Route::get('/access-codes', function (Request $request) {
        $user = $request->user();
        $estate = $user->estates()->wherePivot('status', 'active')->first();
        $occupancy = UnitOccupancy::withoutEstateScope()
            ->where('user_id', $user->id)->where('status', 'active')->first();

        return Inertia::render('Access/Codes', [
            'estateId' => $estate?->id,
            'unitId' => $occupancy?->unit_id,
        ]);
    })->name('access.codes');
});
