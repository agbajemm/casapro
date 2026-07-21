<?php

namespace App\Modules\Core\Automation\Actions;

use App\Modules\Core\Automation\Events\AutomationEvent;
use App\Modules\Core\Models\AutomationRule;

/**
 * What an action handler receives: the estate, the triggering event, and the rule.
 */
class ActionContext
{
    public function __construct(
        public readonly int $estateId,
        public readonly AutomationEvent $event,
        public readonly AutomationRule $rule,
    ) {}

    public function payload(string $key, mixed $default = null): mixed
    {
        return $this->event->payload[$key] ?? $default;
    }
}
