<?php

namespace App\Modules\Amenities\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "loading_bay.reserved" on the Automation bus (amenities.md 4). */
class LoadingBaySlotReserved extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'loading_bay.reserved';
    }
}
