<?php

namespace App\Modules\Ops\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Ops\Events\SosRaised;
use App\Modules\Ops\Events\TicketCreated;
use App\Modules\Ops\Models\SosAlert;
use App\Modules\Ops\Models\Ticket;
use Illuminate\Support\Facades\DB;

/**
 * Single creation path for tickets (ops.md). Computes the SLA window server-side
 * from priority, mints a reference, escalates emergencies (water/fire/lift with a
 * person inside) to an sos_alerts row and the shared sos.raised event, and fires
 * ticket.created. Shared by the HTTP controller and the B6 TicketCreation seam so
 * both routes behave identically.
 */
class TicketService
{
    /** SLA windows in minutes keyed by priority: [respond, resolve]. */
    private const SLA = [
        'emergency' => [60, 240],
        'high' => [120, 1440],
        'normal' => [480, 4320],
        'low' => [1440, 10080],
    ];

    private const EMERGENCY_CATEGORIES = ['fire', 'water'];

    public function __construct(private AutomationDispatcher $dispatcher) {}

    /**
     * @param  array<string,mixed>  $data  category, priority, title, description, unit_id, photos, person_inside
     */
    public function create(User $reporter, int $estateId, array $data): Ticket
    {
        return DB::transaction(function () use ($reporter, $estateId, $data) {
            $category = (string) $data['category'];
            $emergency = $this->isEmergency($category, $data);
            $priority = $emergency ? 'emergency' : (string) ($data['priority'] ?? 'normal');

            [$respondMinutes, $resolveMinutes] = self::SLA[$priority] ?? self::SLA['normal'];
            $now = now();

            $ticket = Ticket::create([
                'estate_id' => $estateId,
                'reported_by' => $reporter->id,
                'unit_id' => $data['unit_id'] ?? null,
                'category' => $category,
                'priority' => $priority,
                'title' => (string) $data['title'],
                'description' => $data['description'] ?? null,
                'status' => 'open',
                'respond_by' => $now->copy()->addMinutes($respondMinutes),
                'resolve_by' => $now->copy()->addMinutes($resolveMinutes),
                'breached' => false,
                'photos' => $data['photos'] ?? null,
            ]);

            $ticket->forceFill(['reference' => 'TKT-'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT)])->save();

            if ($emergency) {
                $this->escalateToSos($ticket, $reporter, $estateId, $category);
            }

            $this->dispatcher->dispatch(new TicketCreated($estateId, [
                'ticket_id' => $ticket->id,
                'category' => $category,
                'priority' => $priority,
                'unit_id' => $ticket->unit_id,
                'emergency' => $emergency,
            ]));

            return $ticket;
        });
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function isEmergency(string $category, array $data): bool
    {
        if (in_array($category, self::EMERGENCY_CATEGORIES, true)) {
            return true;
        }

        return $category === 'lift' && (bool) ($data['person_inside'] ?? false);
    }

    private function escalateToSos(Ticket $ticket, User $reporter, int $estateId, string $category): void
    {
        $sos = SosAlert::create([
            'estate_id' => $estateId,
            'raised_by' => $reporter->id,
            'source' => 'ticket',
            'unit_id' => $ticket->unit_id,
            'category' => $category,
            'status' => 'raised',
            'meta' => ['ticket_id' => $ticket->id],
        ]);

        $ticket->forceFill(['sos_alert_id' => $sos->id])->save();

        $this->dispatcher->dispatch(new SosRaised($estateId, [
            'sos_alert_id' => $sos->id,
            'source' => 'ticket',
            'category' => $category,
            'ticket_id' => $ticket->id,
        ]));
    }
}
