<?php

namespace App\Modules\Diaspora\Seams;

use App\Modules\Ops\Models\Ticket;

/**
 * Real UnitTickets read seam over B4 Ops (integration adapter). Mirrors the open
 * maintenance tickets for an owned unit onto the diaspora owner dashboard,
 * read-only. Object-level ownership is enforced upstream by the dashboard Policy;
 * this seam only reads the Ops tickets table.
 */
class OpsUnitTickets implements UnitTickets
{
    /** Statuses that count as still open for the owner-facing summary. */
    private const OPEN = ['open', 'in_progress'];

    public function openForUnit(int $estateId, int $unitId): array
    {
        return Ticket::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('unit_id', $unitId)
            ->whereIn('status', self::OPEN)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Ticket $t) => [
                'id' => $t->id,
                'title' => (string) $t->title,
                'priority' => (string) $t->priority,
                'status' => (string) $t->status,
                'photo_count' => is_array($t->photos) ? count($t->photos) : 0,
                'opened_at' => $t->created_at?->toIso8601String(),
            ])
            ->all();
    }
}
