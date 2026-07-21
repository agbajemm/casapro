<?php

namespace App\Modules\Access\Support;

use App\Modules\Access\Automation\B3RevocationSweepAction;
use App\Modules\Access\Models\AccessCode;
use App\Modules\Access\Models\Vehicle;
use App\Modules\Access\Policies\AccessCodePolicy;
use App\Modules\Access\Policies\VehiclePolicy;
use App\Modules\Access\Services\AccessCodeMintingService;
use App\Modules\Access\Services\PlateRegistryService;
use App\Modules\AI\Contracts\AccessCodeMinting;
use App\Modules\AI\Contracts\PlateRegistry;
use App\Modules\AI\Contracts\WifiCards;
use App\Modules\Badge\Console\RotateBadgeTokensCommand;
use App\Modules\Core\Automation\ActionRegistry;
use App\Modules\Core\Automation\ScheduleRegistrar;
use App\Modules\Core\Models\PersonalAccessToken;
use App\Modules\Wifi\Console\WifiRotationRemindersCommand;
use App\Modules\Wifi\Models\WifiNetwork;
use App\Modules\Wifi\Policies\WifiNetworkPolicy;
use App\Modules\Wifi\Services\WifiCardsAdapter;
use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

/**
 * One-time boot wiring for the B3 modules (Access, Badge, WiFi), invoked from each
 * module api.php. Idempotent per app instance. Keeps all cross-cutting registration
 * (policies, the ActionRegistry revocation-sweep decorator, B6 seam bindings, the
 * schedule + console commands) in one reviewable place, none of it touching
 * orchestrator-owned config or shared routes.
 */
class ModuleBootstrap
{
    private static bool $scheduleRegistered = false;

    private static bool $commandsRegistered = false;

    public static function boot(): void
    {
        // Per-app-instance guard: the container is rebuilt between tests, so the
        // registrations must re-run on each new container. The three module api.php
        // calls within one app instance are deduped here.
        if (app()->bound('casapro.b3.booted')) {
            return;
        }
        app()->instance('casapro.b3.booted', true);

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        self::registerPolicies();
        self::registerRevocationSweep();
        self::bindSeams();

        if (! self::$scheduleRegistered) {
            self::$scheduleRegistered = true;
            self::registerSchedule();
        }

        if (! self::$commandsRegistered) {
            self::$commandsRegistered = true;
            self::registerCommands();
        }
    }

    private static function registerPolicies(): void
    {
        Gate::policy(AccessCode::class, AccessCodePolicy::class);
        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(WifiNetwork::class, WifiNetworkPolicy::class);
    }

    /**
     * Register B3's revocation handler on the shared ActionRegistry singleton
     * (build order note 2). Deferred via afterResolving so it attaches to the
     * singleton Core binds, regardless of module load order. B1's stock
     * "occupancy.closed: revocation sweep" rule then drives the real B3 sweep:
     * codes voided, badges revoked, WiFi credentials retired.
     */
    private static function registerRevocationSweep(): void
    {
        app()->afterResolving(ActionRegistry::class, function (ActionRegistry $registry) {
            $registry->register('revocation_sweep', new B3RevocationSweepAction);
        });
    }

    private static function bindSeams(): void
    {
        // B3 provides the real implementations of B6's Access/WiFi seams, overriding
        // B6's placeholder stubs (build order note 6).
        app()->bind(AccessCodeMinting::class, AccessCodeMintingService::class);
        app()->bind(PlateRegistry::class, PlateRegistryService::class);
        app()->bind(WifiCards::class, WifiCardsAdapter::class);
    }

    private static function registerSchedule(): void
    {
        ScheduleRegistrar::register(function (Schedule $schedule): void {
            // Badge rotation is already listed in ScheduleRegistrar behind
            // casapro.features.badge.rotation_enabled. WiFi rotation reminders land
            // here behind their own flag.
            if (config('casapro.features.wifi.rotation_reminders_enabled', false)) {
                $schedule->command('wifi:rotation-reminders')->dailyAt('06:00')->timezone('Africa/Lagos');
            }
        });
    }

    private static function registerCommands(): void
    {
        // routes/console.php and bootstrap/app.php are orchestrator-owned, so make
        // the B3 commands resolvable at runtime here (bootstrap registration filed
        // in docs/qa/REQUESTS.md). Illuminate\Console\Application::starting() stores
        // a callback fired when the console kernel boots; it is safe to call during
        // web/api boot (unlike the Artisan facade, which proxies to the Kernel and
        // has no starting() method). Idempotent.
        ConsoleApplication::starting(function ($artisan) {
            $artisan->resolveCommands([
                RotateBadgeTokensCommand::class,
                WifiRotationRemindersCommand::class,
            ]);
        });
    }
}
