<?php

namespace App\Modules\AI\Providers;

use App\Modules\AI\Community\BroadcastComposerService;
use App\Modules\AI\Contracts;
use App\Modules\AI\Contracts\Stubs;
use App\Modules\AI\Jobs\GenerateDunningDrafts;
use App\Modules\AI\Jobs\GenerateOwnerReport;
use App\Modules\AI\Jobs\RunAnomalySentinel;
use App\Modules\AI\Messaging\CatchUpSummarizerService;
use App\Modules\AI\Messaging\ReportTriageService;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Policies\AiConversationPolicy;
use App\Modules\AI\Policies\AiStatusPolicy;
use App\Modules\AI\Support\HttpMessagesTransport;
use App\Modules\AI\Support\MessagesTransport;
use App\Modules\Community\Contracts\BroadcastComposer;
use App\Modules\Core\Automation\ScheduleRegistrar;
use App\Modules\Core\Models\Estate;
use App\Modules\Messaging\Contracts\CatchUpSummarizer;
use App\Modules\Messaging\Contracts\ReportTriage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the AI module: the provider transport (the only class that speaks to
 * api.anthropic.com), the sibling-service seams (bound to narrow stubs/adapters
 * until the real services land, filed in REQUESTS.md), the policies, the
 * ai:view-status gate ability, and the throttle.ai limiter (20/min per user,
 * 240/hour per estate). Registered from the module's api.php so it loads without
 * touching bootstrap/providers.php.
 */
class AiServiceProvider extends ServiceProvider
{
    /** Push schedule jobs once per process (ScheduleRegistrar::$jobs is static). */
    private static bool $scheduleRegistered = false;

    public function register(): void
    {
        // The single wire seam to the provider. Tests bind FakeMessagesTransport.
        $this->app->singleton(MessagesTransport::class, fn ($app) => new HttpMessagesTransport($app->make(Factory::class)));

        // Object-ownership authority for the concierge tools.
        $this->app->bind(Contracts\OccupancyResolver::class, Stubs\OccupancyResolverStub::class);

        // Sibling seams B6 CONSUMES: bind our stubs only if the owning module has
        // not already bound its real implementation (bindIf keeps the real one,
        // whatever the module load order).
        $this->app->bindIf(Contracts\AccessCodeMinting::class, Stubs\AccessCodeMintingStub::class);
        $this->app->bindIf(Contracts\TicketCreation::class, Stubs\TicketCreationStub::class);
        $this->app->bindIf(Contracts\BillingBalances::class, Stubs\BillingBalancesStub::class);
        $this->app->bindIf(Contracts\AmenityService::class, Stubs\AmenityServiceStub::class);
        $this->app->bindIf(Contracts\WifiCards::class, Stubs\WifiCardsStub::class);
        $this->app->bindIf(Contracts\Announcements::class, Stubs\AnnouncementsStub::class);
        $this->app->bindIf(Contracts\ManagerData::class, Stubs\ManagerDataStub::class);
        $this->app->bindIf(Contracts\ArrearsProvider::class, Stubs\ArrearsProviderStub::class);
        $this->app->bindIf(Contracts\DunningDrafts::class, Stubs\DunningDraftsAdapter::class);

        // Vision/report consumer seams (B2/B3/B4/B5 bind their real writers over these).
        $this->app->bindIf(Contracts\MeterReadings::class, Stubs\MeterReadingsStub::class);
        $this->app->bindIf(Contracts\ExpenseLedger::class, Stubs\ExpenseLedgerStub::class);
        $this->app->bindIf(Contracts\InspectionReports::class, Stubs\InspectionReportsStub::class);
        $this->app->bindIf(Contracts\OwnerReports::class, Stubs\OwnerReportsStub::class);
        $this->app->bindIf(Contracts\DocumentIntakeConsumer::class, Stubs\DocumentIntakeConsumerStub::class);

        // Anomaly + plate seams.
        $this->app->bindIf(Contracts\AnomalySignals::class, Stubs\AnomalySignalsStub::class);
        $this->app->bindIf(Contracts\PlateRegistry::class, Stubs\PlateRegistryStub::class);
    }

    public function boot(): void
    {
        Gate::policy(AiConversation::class, AiConversationPolicy::class);
        Gate::define('ai:view-status', [AiStatusPolicy::class, 'view']);

        // throttle.ai: message sends only (SECURITY.md b6 item 14).
        RateLimiter::for('ai', function ($request) {
            $userId = optional($request->user())->id ?: $request->ip();
            $estateId = $request->header('X-Estate-Id') ?: 'none';

            return [
                Limit::perMinute(20)->by('ai:user:'.$userId),
                Limit::perHour(240)->by('ai:estate:'.$estateId),
            ];
        });

        // throttle.default and throttle.public-tour, registered only if the app
        // has not already defined them (avoids clobbering a sibling's limiter).
        if (! RateLimiter::limiter('default')) {
            RateLimiter::for('default', fn ($request) => Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip()));
        }
        if (! RateLimiter::limiter('public-tour')) {
            RateLimiter::for('public-tour', fn ($request) => Limit::perMinute(20)->by($request->ip()));
        }

        $this->bindProvidedSeams();
        $this->registerSchedule();
    }

    /**
     * Seams B6 PROVIDES to sibling modules (B8 Messaging catch-up/report-triage,
     * B4 Community broadcast composer). Each owning module binds a disabled stub in
     * its own boot; we bind the real service in a booted() callback so we are the
     * last writer and win regardless of module load order. Every one keeps the
     * ai_disabled degradation byte identical to the stub it replaces.
     */
    private function bindProvidedSeams(): void
    {
        $this->app->booted(function () {
            if (interface_exists(CatchUpSummarizer::class)) {
                $this->app->bind(CatchUpSummarizer::class, CatchUpSummarizerService::class);
                $this->app->bind(ReportTriage::class, ReportTriageService::class);
            }

            if (interface_exists(BroadcastComposer::class)) {
                $this->app->bind(BroadcastComposer::class, BroadcastComposerService::class);
            }
        });
    }

    /**
     * Push the AI recurring jobs into the single schedule listing (PLAYBOOK 7A,
     * ScheduleRegistrar). Each dispatches per active estate; the jobs themselves
     * no-op with no key and route non-interactive work through the BatchDispatcher.
     */
    private function registerSchedule(): void
    {
        if (self::$scheduleRegistered || ! class_exists(ScheduleRegistrar::class)) {
            return;
        }
        self::$scheduleRegistered = true;

        ScheduleRegistrar::register(function (Schedule $schedule): void {
            // Collections Agent dunning drafts, nightly.
            $schedule->call(function () {
                foreach (self::activeEstateIds() as $estateId) {
                    GenerateDunningDrafts::dispatch($estateId);
                }
            })->dailyAt('01:30')->timezone('Africa/Lagos')->name('ai-dunning-drafts')->withoutOverlapping();

            // Anomaly Sentinel morning brief, daily.
            $schedule->call(function () {
                foreach (self::activeEstateIds() as $estateId) {
                    RunAnomalySentinel::dispatch($estateId);
                }
            })->dailyAt('06:30')->timezone('Africa/Lagos')->name('ai-anomaly-sentinel')->withoutOverlapping();

            // Monthly diaspora Owner Reports, first of the month.
            $schedule->call(function () {
                $period = now('Africa/Lagos')->subMonthNoOverflow()->format('Y-m');
                foreach (Estate::query()->where('status', 'active')->get() as $estate) {
                    $owners = $estate->members()->wherePivot('role', 'diaspora_owner')->pluck('users.id');
                    foreach ($owners as $ownerId) {
                        GenerateOwnerReport::dispatch($estate->id, (int) $ownerId, $period, []);
                    }
                }
            })->monthlyOn(1, '02:00')->timezone('Africa/Lagos')->name('ai-owner-reports')->withoutOverlapping();
        });
    }

    /** @return array<int,int> */
    private static function activeEstateIds(): array
    {
        return Estate::query()->where('status', 'active')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
