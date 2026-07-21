<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "estate.feature_toggled" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class EstateFeatureToggled extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'estate.feature_toggled';
    }
}
