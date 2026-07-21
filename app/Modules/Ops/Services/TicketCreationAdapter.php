<?php

namespace App\Modules\Ops\Services;

use App\Models\User;
use App\Modules\AI\Contracts\TicketCreation;

/**
 * Binds the real Ops ticket creation over B6's TicketCreation stub (the AI
 * `create_ticket` tool). Every ticket the assistant opens is scoped to the calling
 * resident and their unit and rides the same SLA/escalation path as the HTTP route.
 */
class TicketCreationAdapter implements TicketCreation
{
    public function __construct(private TicketService $tickets) {}

    /**
     * @param  array{title:string, description:string, category?:string, unit_id?:int}  $params
     * @return array{id:int, reference:string, status:string, deep_link:string}
     */
    public function createForCaller(User $caller, int $estateId, array $params): array
    {
        $ticket = $this->tickets->create($caller, $estateId, [
            'category' => $params['category'] ?? 'general',
            'priority' => 'normal',
            'title' => $params['title'],
            'description' => $params['description'],
            'unit_id' => $params['unit_id'] ?? null,
        ]);

        return [
            'id' => $ticket->id,
            'reference' => (string) $ticket->reference,
            'status' => $ticket->status,
            'deep_link' => '/ops/tickets/'.$ticket->id,
        ];
    }
}
