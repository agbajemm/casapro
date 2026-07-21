<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Base contract for every domain event on the Automation bus (PLAYBOOK 7A).
 * Each concrete PascalCase event maps 1:1 to a dotted trigger name that
 * automation_rules reference (CONVENTIONS.md "Automation event naming").
 *
 * Downstream builders (B2 to B9) extend this to publish their own events; the
 * dotted trigger() and the payload() snapshot are the frozen shape.
 */
abstract class AutomationEvent
{
    /**
     * @param  array<string,mixed>  $payload
     */
    public function __construct(
        public readonly int $estateId,
        public readonly array $payload = [],
    ) {}

    /** The dotted lowercase trigger name, e.g. "occupancy.closing". */
    abstract public static function trigger(): string;

    /**
     * @return array<string,mixed>
     */
    public function snapshot(): array
    {
        return $this->payload;
    }
}
