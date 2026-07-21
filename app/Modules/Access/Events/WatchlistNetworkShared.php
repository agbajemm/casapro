<?php

namespace App\Modules\Access\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "watchlist.network_shared" (access.md 4). */
class WatchlistNetworkShared extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'watchlist.network_shared';
    }
}
