<?php

use App\Modules\Deposits\Http\Controllers\DepositsWebController;
use Illuminate\Support\Facades\Route;

/*
 * M11 Deposits web pages (Inertia). Loaded by ModuleServiceProvider under the web
 * group. The deposit statement is a both-sides console surface; access is
 * DepositPolicy scoped in the controller. Mirrors GET /deposits/{deposit}/statement.
 */

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/console/deposits/{deposit}/statement', [DepositsWebController::class, 'statement'])->name('deposits.statement');
});
