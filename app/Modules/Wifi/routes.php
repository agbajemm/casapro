<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * M9 web page (Inertia). The Connectivity Card screen. Data loads through the
 * NO-TENANT /api/v1/me/wifi-cards endpoint; the audited reveal is tenant-scoped so
 * the page receives a best-effort estate id for the X-Estate-Id header.
 */

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/wifi', function (Request $request) {
        $estate = $request->user()->estates()->wherePivot('status', 'active')->first();

        return Inertia::render('Wifi/Cards', ['estateId' => $estate?->id]);
    })->name('wifi.cards');
});
