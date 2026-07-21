<?php

use App\Modules\Shortlet\Http\Controllers\ShortletWebController;
use Illuminate\Support\Facades\Route;

/*
 * M10 Shortlet web pages (Inertia). Loaded by ModuleServiceProvider under the web
 * group. Listings and Bookings are the manager/owner console surfaces; StayWelcome
 * is the stayer's own welcome pack. The acting estate resolves from membership and
 * every read is object-level scoped in the controller (SECURITY.md 6.2).
 */

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/console/shortlet/listings', [ShortletWebController::class, 'listings'])->name('shortlet.listings');
    Route::get('/console/shortlet/bookings', [ShortletWebController::class, 'bookings'])->name('shortlet.bookings');

    // Stayer welcome pack (the stayer's own booking, or a manager viewing it).
    Route::get('/stay/{booking}/welcome', [ShortletWebController::class, 'stayWelcome'])->name('shortlet.stay-welcome');
});
