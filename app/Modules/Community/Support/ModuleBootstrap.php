<?php

namespace App\Modules\Community\Support;

use App\Modules\AI\Contracts\Announcements;
use App\Modules\Community\Contracts\BroadcastComposer;
use App\Modules\Community\Models\Announcement;
use App\Modules\Community\Models\Broadcast;
use App\Modules\Community\Models\Document;
use App\Modules\Community\Models\HandbookPage;
use App\Modules\Community\Models\MarketplaceListing;
use App\Modules\Community\Models\Poll;
use App\Modules\Community\Policies\AnnouncementPolicy;
use App\Modules\Community\Policies\BroadcastPolicy;
use App\Modules\Community\Policies\DocumentPolicy;
use App\Modules\Community\Policies\HandbookPolicy;
use App\Modules\Community\Policies\MarketplacePolicy;
use App\Modules\Community\Policies\PollPolicy;
use App\Modules\Community\Services\AnnouncementsAdapter;
use App\Modules\Community\Services\DisabledBroadcastComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One-time boot wiring for M7 Community, invoked from app/Modules/Community/api.php.
 * Registers the Community policy map, binds the real announcements feed over B6's
 * stub and the disabled broadcast composer (B6 overrides it), and registers the
 * throttle.ai limiter. Per-app-instance guard so it re-registers on the rebuilt test
 * container (mirrors the M6 Ops ModuleBootstrap pattern).
 */
class ModuleBootstrap
{
    public static function boot(): void
    {
        if (app()->bound('casapro.community.booted')) {
            return;
        }
        app()->instance('casapro.community.booted', true);

        self::registerPolicies();
        self::bindSeams();
        self::registerRateLimiters();
    }

    private static function registerPolicies(): void
    {
        // Policies Gate resolves from a model argument. VotePolicy and
        // NotificationPolicy key off shared/auxiliary tables and are invoked
        // directly via policyAllows() in the controllers.
        $map = [
            Broadcast::class => BroadcastPolicy::class,
            Announcement::class => AnnouncementPolicy::class,
            Poll::class => PollPolicy::class,
            MarketplaceListing::class => MarketplacePolicy::class,
            Document::class => DocumentPolicy::class,
            HandbookPage::class => HandbookPolicy::class,
        ];

        foreach ($map as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    private static function bindSeams(): void
    {
        // Community owns the real announcements feed over B6's stub.
        app()->bind(Announcements::class, AnnouncementsAdapter::class);

        // Default keyless composer; B6 binds the real CasaPro Intelligence composer
        // over it via a REQUESTS entry (bindIf leaves an existing binding intact).
        app()->bindIf(BroadcastComposer::class, DisabledBroadcastComposer::class);
    }

    private static function registerRateLimiters(): void
    {
        RateLimiter::for('throttle.ai', fn ($request) => [
            Limit::perMinute(20)->by('ai:'.($request->user()?->id ?: $request->ip())),
            Limit::perHour(240)->by('ai:estate:'.$request->header('X-Estate-Id', '0')),
        ]);
    }
}
