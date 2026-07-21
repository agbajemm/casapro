<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * Orchestrator-owned shared routes. Modules register their own routes via
 * app/Providers/ModuleServiceProvider.php; builders never edit this file.
 */

Route::get('/', fn () => Inertia::render('Marketing/Landing'))->name('landing');

// Design-system visual oracle (B7 owns the page; QA asserts against it).
Route::get('/styleguide', fn () => Inertia::render('Marketing/Styleguide'))->name('styleguide');
