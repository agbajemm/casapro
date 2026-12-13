<?php

namespace App\Modules\Push\Providers;

use App\Modules\Core\Automation\ScheduleRegistrar;
use App\Modules\Push\Channels\PushChannel;
use App\Modules\Push\Console\MorningSummaryCommand;
use App\Modules\Push\Drivers\FcmPushDriver;
use App\Modules\Push\Policies\HqPushPolicy;
use App\Support\Drivers\PushDriver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the push rail: the 'push' notification channel, the FCM driver flag
 * override, the HQ policy gates, the throttle.default limiter (defensively), the
 * morning-summary command and its 07:00 Africa/Lagos schedule. Registered from the
 * module's api.php so nothing touches bootstrap/providers.php (orchestrator-owned),
 * the same driver pattern as the other external services. FakePushDriver stays the
 * default so CI is keyless.
 */
class PushServiceProvider extends ServiceProvider
{
    private static bool $scheduleRegistered = false;

    public function register(): void
    {
        // Real FCM delivery lights up only under PUSH_DRIVER=fcm; the fake driver
        // (bound by DriverServiceProvider) stays the default. A REQUESTS entry asks
        // the orchestrator to add the 'fcm' case to DriverServiceProvider for the
        // canonical lifecycle; this self-bind is authoritative meanwhile.
        if (config('casapro.features.push.driver') === 'fcm') {
            $this->app->singleton(PushDriver::class, fn () => new FcmPushDriver);
        }
    }

    public function boot(): void
    {
        // Plug the 'push' channel into the existing notification stack (one stack,
        // three rails). A notification lists 'push' in via() and returns a
        // PushMessage from toPush(); the channel routes it through PushDispatcher.
        $this->app->make(ChannelManager::class)->extend(
            'push',
            fn ($app) => $app->make(PushChannel::class),
        );

        // HQ deliverability gates (named in push.md as HqPushPolicy@viewAny/@view).
        Gate::define('hq-push.viewAny', [HqPushPolicy::class, 'viewAny']);
        Gate::define('hq-push.view', [HqPushPolicy::class, 'view']);

        // throttle.default: Core registers it, but register defensively in case the
        // push module boots first (idempotent, last definition wins).
        if (! RateLimiter::limiter('throttle.default')) {
            RateLimiter::for('throttle.default', fn ($request) => Limit::perMinute(120)->by(
                ($request->user()?->id ?: $request->ip()).'|'.($request->header('X-Estate-Id') ?? '')
            ));
        }

        if ($this->app->runningInConsole()) {
            $this->commands([MorningSummaryCommand::class]);
        }

        if (! self::$scheduleRegistered) {
            self::$scheduleRegistered = true;
            ScheduleRegistrar::register(function (Schedule $schedule): void {
                $schedule->command('push:morning-summary')
                    ->dailyAt('07:00')
                    ->timezone('Africa/Lagos')
                    ->name('push-morning-summary')
                    ->withoutOverlapping();
            });
        }
    }
}
