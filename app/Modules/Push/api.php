<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\HQ\Http\Middleware\EnsureHqAdmin;
use App\Modules\Push\Http\Controllers\HqPushController;
use App\Modules\Push\Providers\PushServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * Push notifications API (docs/api/push.md). Owned by B9. The device lifecycle
 * (POST/GET/DELETE /me/devices) and the notification-preference endpoints are
 * Core-owned (B1) surfaces the push rail consumes; this module registers only the
 * HQ deliverability observability endpoints plus the module service provider (the
 * 'push' channel, the FCM driver flag, policy gates, the morning-summary schedule),
 * so bindings load without touching bootstrap/providers.php (orchestrator-owned).
 */
app()->register(PushServiceProvider::class);

// HQ deliverability panel (NO-TENANT HQ scope, hq_admin only). Mirrors the HQ
// module's guard stack: full (non-stayer) token + hq_admin + throttle.default.
Route::prefix('api/v1/hq/push')
    ->middleware(['auth:sanctum', EnsureTokenAbilities::class.':full', EnsureHqAdmin::class, 'throttle:throttle.default'])
    ->group(function () {
        Route::get('/deliveries', [HqPushController::class, 'deliveries']);
        Route::get('/summary', [HqPushController::class, 'summary']);
    });
