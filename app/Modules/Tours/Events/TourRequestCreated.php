<?php

namespace App\Modules\Tours\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "tour.request_created" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class TourRequestCreated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'tour.request_created';
    }
}
