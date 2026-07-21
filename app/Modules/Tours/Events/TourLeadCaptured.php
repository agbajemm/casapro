<?php

namespace App\Modules\Tours\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "tour.lead_captured" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class TourLeadCaptured extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'tour.lead_captured';
    }
}
