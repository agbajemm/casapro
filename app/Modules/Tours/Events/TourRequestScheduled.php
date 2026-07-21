<?php

namespace App\Modules\Tours\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "tour.request_scheduled" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class TourRequestScheduled extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'tour.request_scheduled';
    }
}
