<?php

namespace App\Modules\AI\Providers;

use App\Modules\AI\Contracts;
use App\Modules\AI\Contracts\Stubs;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Policies\AiConversationPolicy;
use App\Modules\AI\Policies\AiStatusPolicy;
use App\Modules\AI\Support\HttpMessagesTransport;
use App\Modules\AI\Support\MessagesTransport;
use Illuminate\Cache\RateLimiting\Limit;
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
    public function register(): void
    {
        // The single wire seam to the provider. Tests bind FakeMessagesTransport.
        $this->app->singleton(MessagesTransport::class, fn ($app) => new HttpMessagesTransport($app->make(Factory::class)));

        // Object-ownership authority for the concierge tools.
        $this->app->bind(Contracts\OccupancyResolver::class, Stubs\OccupancyResolverStub::class);

        // Concierge sibling seams.
        $this->app->bind(Contracts\AccessCodeMinting::class, Stubs\AccessCodeMintingStub::class);
        $this->app->bind(Contracts\TicketCreation::class, Stubs\TicketCreationStub::class);
        $this->app->bind(Contracts\BillingBalances::class, Stubs\BillingBalancesStub::class);
        $this->app->bind(Contracts\AmenityService::class, Stubs\AmenityServiceStub::class);
        $this->app->bind(Contracts\WifiCards::class, Stubs\WifiCardsStub::class);
        $this->app->bind(Contracts\Announcements::class, Stubs\AnnouncementsStub::class);

        // Manager copilot data seam.
        $this->app->bind(Contracts\ManagerData::class, Stubs\ManagerDataStub::class);

        // Collections seams (B2 owns dunning_messages; adapter writes drafts).
        $this->app->bind(Contracts\ArrearsProvider::class, Stubs\ArrearsProviderStub::class);
        $this->app->bind(Contracts\DunningDrafts::class, Stubs\DunningDraftsAdapter::class);

        // Vision consumer seams (B2/B3/B4/B5).
        $this->app->bind(Contracts\MeterReadings::class, Stubs\MeterReadingsStub::class);
        $this->app->bind(Contracts\ExpenseLedger::class, Stubs\ExpenseLedgerStub::class);
        $this->app->bind(Contracts\InspectionReports::class, Stubs\InspectionReportsStub::class);
        $this->app->bind(Contracts\OwnerReports::class, Stubs\OwnerReportsStub::class);
        $this->app->bind(Contracts\DocumentIntakeConsumer::class, Stubs\DocumentIntakeConsumerStub::class);

        // Anomaly + plate seams.
        $this->app->bind(Contracts\AnomalySignals::class, Stubs\AnomalySignalsStub::class);
        $this->app->bind(Contracts\PlateRegistry::class, Stubs\PlateRegistryStub::class);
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
    }
}
