<?php

use App\Modules\Access\Support\ModuleBootstrap;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Wifi\Http\Controllers\WifiCardController;
use App\Modules\Wifi\Http\Controllers\WifiCredentialController;
use App\Modules\Wifi\Http\Controllers\WifiCredentialViewController;
use App\Modules\Wifi\Http\Controllers\WifiNetworkController;
use App\Modules\Wifi\Http\Controllers\WifiRotationController;
use Illuminate\Support\Facades\Route;

/*
 * M9 WiFi and Connectivity API (wifi.md). Tenant management surfaces require
 * auth:sanctum + estate + a full token. The Connectivity Card (/me/wifi-cards*) is
 * NO-TENANT and reachable by a restricted stayer token (me:wifi ability).
 */
ModuleBootstrap::boot();

// --- Tenant management + reveal (full tokens) -------------------------------
Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full'])
    ->group(function () {

        Route::middleware('throttle:throttle.default')->group(function () {
            // Networks.
            Route::get('/wifi-networks', [WifiNetworkController::class, 'index']);
            Route::post('/wifi-networks', [WifiNetworkController::class, 'store']);
            Route::get('/wifi-networks/{network}', [WifiNetworkController::class, 'show']);
            Route::patch('/wifi-networks/{network}', [WifiNetworkController::class, 'update']);
            Route::delete('/wifi-networks/{network}', [WifiNetworkController::class, 'destroy']);

            // Credentials.
            Route::get('/wifi-networks/{network}/credentials', [WifiCredentialController::class, 'index']);
            Route::post('/wifi-networks/{network}/credentials', [WifiCredentialController::class, 'store']);
            Route::patch('/wifi-credentials/{credential}', [WifiCredentialController::class, 'update']);

            // Rotation.
            Route::get('/wifi-networks/{network}/rotation', [WifiRotationController::class, 'show']);
            Route::put('/wifi-networks/{network}/rotation', [WifiRotationController::class, 'update']);
            Route::post('/wifi-networks/{network}/rotate', [WifiRotationController::class, 'rotate']);

            // Reveal audit.
            Route::get('/wifi-credential-views', [WifiCredentialViewController::class, 'index']);
        });

        // Audited reveal: throttle.credential-reveal, step-up beyond own unit.
        Route::post('/wifi-credentials/{credential}/reveal', [WifiCredentialController::class, 'reveal'])
            ->middleware('throttle:throttle.credential-reveal');
    });

// --- Connectivity Card (NO-TENANT; stayer me:wifi token allowed) ------------
Route::prefix('api/v1')
    ->middleware(['auth:sanctum', EnsureTokenAbilities::class.':me:wifi', 'throttle:throttle.default'])
    ->group(function () {
        Route::get('/me/wifi-cards', [WifiCardController::class, 'index']);
        Route::get('/me/wifi-cards/{network}', [WifiCardController::class, 'show']);
        Route::post('/me/wifi-cards/{network}/share-guest', [WifiCardController::class, 'shareGuest']);
    });
