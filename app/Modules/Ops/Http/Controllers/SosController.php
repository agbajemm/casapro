<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Core\Services\NotificationWriter;
use App\Modules\Ops\Http\Requests\ResolveSosRequest;
use App\Modules\Ops\Models\SosAlert;
use App\Modules\Ops\Notifications\SosAcknowledgedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SOS lifecycle (ops.md, checklist item 6). List/detail/acknowledge/resolve live
 * here; B3 owns the raise. Acknowledge and resolve are audited. Raiser PII is never
 * surfaced to the console: presenters expose ids only, never name or phone.
 */
class SosController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', SosAlert::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = SosAlert::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (SosAlert $s) => $this->summary($s),
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $sos = SosAlert::find($id);

        if (! $sos) {
            return $this->error('not_found', 'SOS alert not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $sos)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($sos));
    }

    public function acknowledge(Request $request, int $id, AuditWriter $audit, NotificationWriter $writer): JsonResponse
    {
        $sos = SosAlert::find($id);

        if (! $sos) {
            return $this->error('not_found', 'SOS alert not found.', [], 404);
        }

        if (! $this->allows($request, 'acknowledge', $sos)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        if ($sos->status === 'resolved') {
            return $this->error('conflict', 'This alert is already resolved.', [], 409);
        }

        $sos->forceFill([
            'status' => 'acknowledged',
            'acknowledged_by' => $request->user()->id,
            'acknowledged_at' => now(),
        ])->save();

        $audit->write(
            action: 'sos.acknowledged',
            estateId: (int) $sos->estate_id,
            actorId: $request->user()->id,
            subjectType: SosAlert::class,
            subjectId: $sos->id,
            payload: ['source' => $sos->source, 'category' => $sos->category],
        );

        // Urgent-set notice to the raiser: security is responding (push.md).
        if ($sos->raised_by) {
            (new SosAcknowledgedNotification((int) $sos->estate_id, $sos->id))
                ->deliver($writer, (int) $sos->raised_by);
        }

        return $this->data($this->detail($sos));
    }

    public function resolve(Request $request, int $id, ResolveSosRequest $resolveRequest, AuditWriter $audit): JsonResponse
    {
        $sos = SosAlert::find($id);

        if (! $sos) {
            return $this->error('not_found', 'SOS alert not found.', [], 404);
        }

        if (! $this->allows($request, 'resolve', $sos)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $sos->forceFill([
            'status' => 'resolved',
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
            'outcome_note' => $resolveRequest->validated()['outcome_note'],
        ])->save();

        $audit->write(
            action: 'sos.resolved',
            estateId: (int) $sos->estate_id,
            actorId: $request->user()->id,
            subjectType: SosAlert::class,
            subjectId: $sos->id,
            payload: ['source' => $sos->source, 'category' => $sos->category],
        );

        return $this->data($this->detail($sos));
    }

    private function summary(SosAlert $s): array
    {
        return [
            'id' => $s->id,
            'source' => $s->source,
            // PII redaction (item 6): the raiser is an opaque id and unit only.
            'raised_by' => $s->raised_by,
            'unit_id' => $s->unit_id,
            'category' => $s->category,
            'status' => $s->status,
            'created_at' => $s->created_at?->toIso8601String(),
        ];
    }

    private function detail(SosAlert $s): array
    {
        return $this->summary($s) + [
            'location' => $s->location,
            'outcome_note' => $s->outcome_note,
            'response_trail' => [
                'acknowledged_by' => $s->acknowledged_by,
                'acknowledged_at' => $s->acknowledged_at?->toIso8601String(),
                'resolved_by' => $s->resolved_by,
                'resolved_at' => $s->resolved_at?->toIso8601String(),
            ],
        ];
    }
}
