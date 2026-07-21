<?php

namespace App\Modules\Community\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "marketplace.listing_reported" on the Automation bus (community.md
 * Section 4). Feeds the moderation queue and AI triage when enabled.
 */
class MarketplaceListingReported extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'marketplace.listing_reported';
    }
}
