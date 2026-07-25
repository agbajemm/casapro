<?php

use App\Modules\HQ\Http\Controllers\Web\HqWebController;
use App\Modules\HQ\Http\Middleware\EnsureHqAdmin;
use Illuminate\Support\Facades\Route;

/*
 * HQ web (session) routes. The browser-facing HQ console lives in this module
 * rather than in Core because its page data is cross-estate and
 * withoutEstateScope() is legal only inside app/Modules/HQ (PLAYBOOK 4).
 */
Route::middleware(['auth', 'verified', EnsureHqAdmin::class])->group(function () {
    Route::get('/hq', [HqWebController::class, 'metrics'])->name('hq.home');
    Route::get('/hq/estates', [HqWebController::class, 'estates'])->name('hq.estates');
    Route::get('/hq/estates/new', [HqWebController::class, 'onboarding'])->name('hq.estates.new');
});
