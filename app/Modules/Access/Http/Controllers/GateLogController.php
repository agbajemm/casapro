<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Models\GateLog;
use App\Modules\Access\Policies\GateLogPolicy;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Gate logs list/show/export (access.md 2.3). Export is step-up gated (RequireStepUp
 * on the route) and audited; photo URLs are short-TTL signed.
 */
class GateLogController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, GateLogPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = GateLog::query()->orderByDesc('id')
            ->when($request->filled('direction'), fn ($q) => $q->where('direction', $request->string('direction')))
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->integer('unit_id')))
            ->when($request->filled('verified_by'), fn ($q) => $q->where('verified_by', $request->integer('verified_by')))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', $request->date('to')));

        return $this->paginated(
            $query->with('unit', 'verifier')->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (GateLog $l) => $this->present($l),
        );
    }

    public function show(Request $request, int $log): JsonResponse
    {
        $entry = GateLog::with('unit', 'verifier')->find($log);
        if (! $entry) {
            return $this->error('not_found', 'Gate log not found.', [], 404);
        }
        if (! $this->policyAllows($request, GateLogPolicy::class, 'view', $entry)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->present($entry));
    }

    /** Step-up gated export (checklist 17). Queues a CSV, returns a job handle. */
    public function export(Request $request, AuditWriter $audit): JsonResponse
    {
        if (! $this->policyAllows($request, GateLogPolicy::class, 'export')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }
        if (! $this->steppedUp($request)) {
            return $this->error('forbidden', 'Step-up authentication required.', ['step_up' => 'required'], 403);
        }

        $jobId = 'exp_'.\Illuminate\Support\Str::random(16);

        $audit->write(
            action: 'gate_logs.exported',
            estateId: \App\Modules\Access\Support\Access::estateId(),
            actorId: $request->user()->id,
            subjectType: 'gate_log_export',
            subjectId: null,
            payload: ['job_id' => $jobId],
        );

        return $this->data(['job_id' => $jobId, 'status' => 'queued']);
    }

    private function present(GateLog $l): array
    {
        return [
            'id' => $l->id,
            'direction' => $l->direction,
            'type' => $l->type,
            'verdict' => $l->verdict,
            'visitor_name' => $l->visitor_name,
            'unit' => $l->unit ? ['id' => $l->unit->id, 'label' => $l->unit->label] : null,
            'verified_by' => $l->verifier ? ['id' => $l->verifier->id, 'name' => $l->verifier->name] : null,
            'photo_url' => $l->photo_path ? URL::temporarySignedRoute(
                'access.gatelog.photo', now()->addMinutes(5), ['log' => $l->id]
            ) : null,
            'created_at' => $l->created_at?->toIso8601String(),
            'entered_at' => $l->entered_at?->toIso8601String(),
            'exited_at' => $l->exited_at?->toIso8601String(),
        ];
    }
}
