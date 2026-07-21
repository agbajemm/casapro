<?php

namespace App\Modules\Deliveries\Support;

use App\Modules\Core\Automation\ActionRegistry;
use App\Modules\Core\Automation\ScheduleRegistrar;
use App\Modules\Deliveries\Automation\DropClosedOccupantAction;
use App\Modules\Deliveries\Console\CustodyAgingSweepCommand;
use App\Modules\Deliveries\Console\PurgeDeliveryPiiCommand;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliverySetting;
use App\Modules\Deliveries\Models\SavedVendor;
use App\Modules\Deliveries\Policies\ConsoleDeliveryPolicy;
use App\Modules\Deliveries\Policies\DeliveryPolicy;
use App\Modules\Deliveries\Policies\DeliverySettingPolicy;
use App\Modules\Deliveries\Policies\SavedVendorPolicy;
use App\Modules\Deliveries\Seams\AccessDeliveryCodeMinter;
use App\Modules\Deliveries\Seams\BadgeHandoverVerifier;
use App\Modules\Deliveries\Seams\BadgeHandoverVerifierAdapter;
use App\Modules\Deliveries\Seams\Concierge\DeliveriesQuery;
use App\Modules\Deliveries\Seams\Concierge\DeliveryActions;
use App\Modules\Deliveries\Seams\DegradableParcelSnapExtractor;
use App\Modules\Deliveries\Seams\DeliveryCodeMinter;
use App\Modules\Deliveries\Seams\Fakes\FakeBadgeHandoverVerifier;
use App\Modules\Deliveries\Seams\Fakes\FakeDeliveryCodeMinter;
use App\Modules\Deliveries\Seams\LockerDriver;
use App\Modules\Deliveries\Seams\NullLockerDriver;
use App\Modules\Deliveries\Seams\ParcelSnapExtractor;
use App\Modules\Deliveries\Services\ConciergeDeliveryBridge;
use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;

/**
 * One-time boot wiring for B10 Deliveries, invoked from the module api.php. Idempotent
 * per app instance (the container is rebuilt between tests). Keeps all cross-cutting
 * registration in one reviewable place, none of it touching orchestrator-owned config
 * or shared routes: policies, the seam bindings (real B3 adapters win over the fakes),
 * the LockerDriver selection, the occupancy.closed ActionRegistry handler, and the
 * schedule + console commands.
 */
class DeliveriesBootstrap
{
    private static bool $scheduleRegistered = false;

    public static function boot(): void
    {
        // Command registration runs on every app boot (the console bootstrappers are
        // rebuilt per test, so a once-per-process guard would leave later tests
        // without the commands). It is idempotent: resolveCommands dedupes.
        self::registerCommands();

        if (app()->bound('casapro.b10.booted')) {
            return;
        }
        app()->instance('casapro.b10.booted', true);

        self::registerPolicies();
        self::bindSeams();
        self::registerOccupancyClosedHandler();

        if (! self::$scheduleRegistered) {
            self::$scheduleRegistered = true;
            self::registerSchedule();
        }
    }

    private static function registerPolicies(): void
    {
        Gate::policy(Delivery::class, DeliveryPolicy::class);
        Gate::policy(SavedVendor::class, SavedVendorPolicy::class);
        Gate::policy(DeliverySetting::class, DeliverySettingPolicy::class);
        // GateDeliveryPolicy, ConsoleDeliveryPolicy, LockerPolicy are role-only and
        // resolved directly by the controllers (no model binding needed).
    }

    /**
     * Seams to B3 (Access code mint, Badge check) default to fakes and are rebound to
     * the real adapters on boot so they win regardless of module load order (B5's
     * pattern). Parcel Snap defaults to the degradable extractor; the LockerDriver is
     * selected from config and stays inert until hardware is installed. The concierge
     * bridge satisfies B6's DeliveriesQuery / DeliveryActions tool seams.
     */
    private static function bindSeams(): void
    {
        app()->bindIf(DeliveryCodeMinter::class, FakeDeliveryCodeMinter::class);
        app()->bindIf(BadgeHandoverVerifier::class, FakeBadgeHandoverVerifier::class);
        app()->bindIf(ParcelSnapExtractor::class, DegradableParcelSnapExtractor::class);

        app()->booted(function () {
            // Real B3 adapters win over the fakes at integration.
            app()->bind(DeliveryCodeMinter::class, AccessDeliveryCodeMinter::class);
            app()->bind(BadgeHandoverVerifier::class, BadgeHandoverVerifierAdapter::class);
        });

        // LockerDriver: config-selected. "none" (default) -> the inert null driver.
        app()->singleton(LockerDriver::class, function () {
            return match (config('casapro.features.locker.driver', 'none')) {
                default => new NullLockerDriver,
            };
        });

        // Concierge tool seams B6 binds to (both satisfied by one bridge).
        app()->bind(DeliveriesQuery::class, ConciergeDeliveryBridge::class);
        app()->bind(DeliveryActions::class, ConciergeDeliveryBridge::class);
    }

    /** Register the occupancy.closed drop handler on the shared ActionRegistry. */
    private static function registerOccupancyClosedHandler(): void
    {
        app()->afterResolving(ActionRegistry::class, function (ActionRegistry $registry) {
            $registry->register('delivery_staff_policy_purge', new DropClosedOccupantAction);
        });
    }

    private static function registerSchedule(): void
    {
        ScheduleRegistrar::register(function (Schedule $schedule): void {
            if (config('casapro.features.deliveries.custody_sweep_enabled', false)) {
                $schedule->command('deliveries:custody-sweep')
                    ->dailyAt('08:00')->timezone('Africa/Lagos')
                    ->name('deliveries-custody-sweep')->withoutOverlapping();
            }

            if (config('casapro.features.deliveries.pii_purge_enabled', false)) {
                $schedule->command('deliveries:purge-pii')
                    ->dailyAt('03:30')->timezone('Africa/Lagos')
                    ->name('deliveries-purge-pii')->withoutOverlapping();
            }
        });
    }

    private static function registerCommands(): void
    {
        // routes/console.php and bootstrap/app.php are orchestrator-owned, so make the
        // B10 commands resolvable at runtime here (REQUESTS filed). Idempotent.
        ConsoleApplication::starting(function ($artisan) {
            $artisan->resolveCommands([
                CustodyAgingSweepCommand::class,
                PurgeDeliveryPiiCommand::class,
            ]);
        });
    }
}
