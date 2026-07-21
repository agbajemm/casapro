<?php

namespace App\Modules\Ops\Support;

/**
 * Ticket lifecycle guard (ops.md): open -> in_progress -> resolved -> closed. A
 * resolved ticket may be reopened to in_progress. Any other move is illegal and
 * the controller returns 409 conflict (checklist item 3).
 */
class TicketStateMachine
{
    public const TRANSITIONS = [
        'open' => ['in_progress'],
        'in_progress' => ['resolved'],
        'resolved' => ['closed', 'in_progress'],
        'closed' => [],
    ];

    public static function allows(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public static function isState(string $state): bool
    {
        return array_key_exists($state, self::TRANSITIONS);
    }
}
