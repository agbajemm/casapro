<?php

namespace App\Modules\Ops\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Ops\Models\Ticket;
use App\Modules\Ops\Support\OpsAccess;

/**
 * Tickets (ops.md, checklist items 1 and 3). Operations roles run the queue;
 * residents create and see only their own tickets (object-level ownership). A
 * resident reading another unit's ticket is denied (IDOR 403/404).
 */
class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return OpsAccess::operates($user);
    }

    /** Any active member may open a ticket (residents included). */
    public function create(User $user): bool
    {
        return OpsAccess::member($user);
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return OpsAccess::operates($user) || $this->owns($user, $ticket);
    }

    /** The resident's own-tickets list. */
    public function viewOwn(User $user): bool
    {
        return OpsAccess::member($user);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return OpsAccess::operates($user) || $this->owns($user, $ticket);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return OpsAccess::facility($user);
    }

    public function transition(User $user, Ticket $ticket): bool
    {
        return OpsAccess::facility($user);
    }

    /** Only the reporting resident rates (closed-state check lives in the controller). */
    public function rate(User $user, Ticket $ticket): bool
    {
        return (int) $ticket->reported_by === (int) $user->id;
    }

    private function owns(User $user, Ticket $ticket): bool
    {
        if ((int) $ticket->reported_by === (int) $user->id) {
            return true;
        }

        return Access::occupiesUnit($user, $ticket->unit_id, $ticket->estate_id);
    }
}
