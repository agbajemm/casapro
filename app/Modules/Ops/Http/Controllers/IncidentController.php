<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Ops\Events\IncidentLogged;
use App\Modules\Ops\Http\Requests\StoreIncidentRequest;
use App\Modules\Ops\Models\Incident;
use App\Modules\Ops\Models\SosAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Incident log (ops.md). Manual entries are audited; a linked SOS is surfaced. */
class IncidentController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Incident::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Incident::query()
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Incident $i) => $this->summary($i),
        );
    }

    public function store(StoreIncidentRequest $request, AutomationDispatcher $dispatcher, AuditWriter $audit): JsonResponse
    {
        if (! $this->allows($request, 'create', Incident::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $incident = Incident::create([
            'reported_by' => $request->user()->id,
            'category' => $data['category'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'severity' => $data['severity'] ?? 'medium',
            'occurred_at' => $data['occurred_at'] ?? now(),
            'location' => $data['location'] ?? null,
            'photos' => $data['photos'] ?? null,
            'status' => 'open',
        ]);

        $audit->write(
            action: 'incident.created',
            estateId: (int) $incident->estate_id,
            actorId: $request->user()->id,
            subjectType: Incident::class,
            subjectId: $incident->id,
            payload: ['category' => $incident->category, 'severity' => $incident->severity],
        );

        $dispatcher->dispatch(new IncidentLogged((int) $incident->estate_id, [
            'incident_id' => $incident->id,
            'category' => $incident->category,
            'severity' => $incident->severity,
        ]));

        return $this->data($this->detail($incident), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $incident = Incident::find($id);

        if (! $incident) {
            return $this->error('not_found', 'Incident not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $incident)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($incident, withSos: true));
    }

    private function summary(Incident $i): array
    {
        return [
            'id' => $i->id,
            'category' => $i->category,
            'title' => $i->title,
            'severity' => $i->severity,
            'status' => $i->status,
            'occurred_at' => $i->occurred_at?->toIso8601String(),
        ];
    }

    private function detail(Incident $i, bool $withSos = false): array
    {
        $detail = $this->summary($i) + [
            'description' => $i->description,
            'location' => $i->location,
            'photos' => $i->photos ?? [],
            'sos_alert_id' => $i->sos_alert_id,
            'reported_by' => $i->reported_by,
        ];

        if ($withSos && $i->sos_alert_id) {
            $sos = SosAlert::find($i->sos_alert_id);
            $detail['sos'] = $sos ? [
                'id' => $sos->id,
                'status' => $sos->status,
                'category' => $sos->category,
                'source' => $sos->source,
            ] : null;
        }

        return $detail;
    }
}
