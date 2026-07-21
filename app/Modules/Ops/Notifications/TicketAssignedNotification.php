<?php

namespace App\Modules\Ops\Notifications;

/** The reporting resident is told their ticket is being worked (ops.md). */
class TicketAssignedNotification extends OpsNotification
{
    public function __construct(
        int $estateId,
        public readonly int $ticketId,
        public readonly string $reference,
    ) {
        parent::__construct($estateId);
    }

    public function title(): string
    {
        return 'Your ticket is on its way';
    }

    public function body(): ?string
    {
        return "Ticket {$this->reference} has been assigned to a technician.";
    }

    public function deepLink(): string
    {
        return '/ops/tickets/'.$this->ticketId;
    }

    protected function collapseKey(): string
    {
        return 'ticket-'.$this->ticketId;
    }
}
