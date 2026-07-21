<?php

use App\Modules\Diaspora\Http\Controllers\DiasporaWebController;
use App\Modules\Diaspora\Http\Controllers\MediaDownloadController;
use Illuminate\Support\Facades\Route;

/*
 * M12 Diaspora web pages (Inertia) + the shared B5 signed media route. Loaded by
 * ModuleServiceProvider under the web group. Owner reads are object-level scoped in
 * the controllers (IDOR primary risk, SECURITY.md 6.2). media.download streams
 * private-disk owner/evidence media behind a short-TTL signed URL, re-checking the
 * owning model's Policy so a leaked link cannot cross ownership.
 */

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/owner/units/{unit}/dashboard', [DiasporaWebController::class, 'ownerDashboard'])->name('owner.dashboard');
    Route::get('/owner/reports/{report}', [DiasporaWebController::class, 'ownerReport'])->name('owner.report');
});

// Short-TTL signed private-disk media (owner snapshots, inspection evidence). The
// consuming controllers mint relative signed URLs (absolute: false), so the
// signature is validated relative to match.
Route::middleware(['web', 'auth', 'signed:relative'])->group(function () {
    Route::get('/media/download', [MediaDownloadController::class, 'show'])->name('media.download');
});
