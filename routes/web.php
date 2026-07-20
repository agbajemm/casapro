<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * Orchestrator-owned shared routes. Modules register their own routes via
 * app/Providers/ModuleServiceProvider.php; builders never edit this file.
 */

Route::get('/', fn () => Inertia::render('Marketing/Landing'))->name('landing');
