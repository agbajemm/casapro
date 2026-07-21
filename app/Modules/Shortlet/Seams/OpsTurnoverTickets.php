<?php

namespace App\Modules\Shortlet\Seams;

use App\Modules\Ops\Services\TicketService;
use App\Modules\Shortlet\Seams\Support\ResolvesSeamActor;

/**
 * Real TurnoverTickets over B4 Ops (integration adapter). The checkout sweep
 * auto-opens a cleaner turnover ticket through the same B4 TicketService the HTTP
 * route and the B6 create_ticket tool use, so the ticket rides the identical
 * SLA/escalation path. B5 keeps only the returned id/reference/status.
 */
class OpsTurnoverTickets implements TurnoverTickets
{
    use ResolvesSeamActor;

    public function __construct(private TicketService $tickets) {}

    public function createTurnover(int $estateId, int $unitId, int $bookingId, string $note): array
    {
        $ticket = $this->tickets->create($this->seamActor($estateId), $estateId, [
            'category' => 'cleaning',
            'priority' => 'normal',
            'title' => 'Turnover clean after shortlet checkout',
            'description' => $note,
            'unit_id' => $unitId,
        ]);

        return [
            'id' => $ticket->id,
            'reference' => (string) $ticket->reference,
            'status' => $ticket->status,
        ];
    }
}
