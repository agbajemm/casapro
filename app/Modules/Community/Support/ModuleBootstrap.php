<?php

namespace App\Modules\Community\Support;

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
use Illuminate\Support\Facades\Gate;

/**
 * One-time boot wiring for M7 Community, invoked from app/Modules/Community/api.php.
 * Registers the Community policy map. Per-app-instance guard so it re-registers on
 * the rebuilt test container (mirrors the M6 Ops ModuleBootstrap pattern).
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
}
