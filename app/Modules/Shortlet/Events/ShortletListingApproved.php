<?php

namespace App\Modules\Shortlet\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "shortlet.listing_approved" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class ShortletListingApproved extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'shortlet.listing_approved';
    }
}
