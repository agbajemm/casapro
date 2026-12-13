<?php

namespace App\Modules\Messaging\Providers;

use App\Modules\Core\Automation\ActionRegistry;
use App\Modules\Core\Automation\ScheduleRegistrar;
use App\Modules\Messaging\Automation\Actions\RemoveOccupancyMembershipAction;
use App\Modules\Messaging\Automation\Actions\SyncOccupancyMembershipAction;
use App\Modules\Messaging\Console\PurgeAgedMessagesCommand;
use App\Modules\Messaging\Jobs\DispatchChannelDigests;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Policies\ChannelPolicy;
use App\Modules\Messaging\Policies\MessagePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Wires M14: the object-level policies, the
 * throttle.messaging-send limiter (flood-hostile, normal-chat invisible), the
 * membership-follows-occupancy ActionRegistry handlers, and the digest + purge
 * schedule. Registered from the module api.php so bootstrap/providers stays
 * orchestrator-owned.
 */
class MessagingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->commands([PurgeAgedMessagesCommand::class]);
    }

    public function boot(): void
    {
        Gate::policy(Channel::class, ChannelPolicy::class);
        Gate::policy(Message::class, MessagePolicy::class);

        $this->registerThrottles();
        $this->registerMembershipAutomation();
        $this->registerSchedule();
    }

    private function registerThrottles(): void
    {
        // Sends: invisible in normal chat, hostile to floods (SECURITY.md b8 item 4).
        RateLimiter::for('throttle.messaging-send', fn ($request) => [
            Limit::perMinute(30)->by('msg:user:'.($request->user()?->id ?: $request->ip())),
            Limit::perMinute(300)->by('msg:estate:'.($request->header('X-Estate-Id') ?: 'none')),
        ]);

    }

    private function registerMembershipAutomation(): void
    {
        if (! $this->app->bound(ActionRegistry::class)) {
            return;
        }

        $registry = $this->app->make(ActionRegistry::class);
        $registry->register('messaging.sync_membership', $this->app->make(SyncOccupancyMembershipAction::class));
        $registry->register('messaging.remove_membership', $this->app->make(RemoveOccupancyMembershipAction::class));
    }

    private function registerSchedule(): void
    {
        ScheduleRegistrar::register(function (Schedule $schedule) {
            // Hourly chatter email digest, 7:00 to 22:00 Africa/Lagos (A2).
            $schedule->job(new DispatchChannelDigests('hourly'))
                ->hourly()
                ->between('7:00', '22:00')
                ->timezone('Africa/Lagos')
                ->name('messaging-digest-hourly')
                ->withoutOverlapping();

            // Daily digest for members who chose digest_daily.
            $schedule->job(new DispatchChannelDigests('daily'))
                ->dailyAt('08:00')
                ->timezone('Africa/Lagos')
                ->name('messaging-digest-daily')
                ->withoutOverlapping();

            // Retention purge (default 24 months; A5, checklist 16).
            $schedule->command('messaging:purge')
                ->dailyAt('03:30')
                ->timezone('Africa/Lagos')
                ->name('messaging-retention-purge')
                ->withoutOverlapping();
        });
    }
}
