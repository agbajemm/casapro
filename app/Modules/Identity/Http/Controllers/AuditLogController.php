<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Identity\Policies\AuditLogPolicy;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin audit-log read (identity.md 2.6). Scoped to the current estate; audit
 * rows are never mutated (append-only, SECURITY.md 11). Policy: AuditLogPolicy.
 */
class AuditLogController extends ApiController
{
    public function __construct(private AuditLogPolicy $policy, private TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($this->policy->viewAny($request->user()), 403);

        $query = AuditLog::where('estate_id', $this->tenant->id())
            ->when($request->query('subject_type'), fn ($q, $t) => $q->where('subject_type', $t))
            ->when($request->integer('actor_id'), fn ($q, $id) => $q->where('actor_id', $id))
            ->when($request->query('from'), fn ($q, $d) => $q->where('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->where('created_at', '<=', $d))
            ->orderByDesc('id');

        $page = $query->cursorPaginate($request->integer('per_page', 25));

        return $this->paginated($page, fn (AuditLog $log) => $this->row($log));
    }

    public function show(Request $request, AuditLog $auditLog): JsonResponse
    {
        abort_unless($this->policy->view($request->user(), $auditLog), 403);
        abort_unless($auditLog->estate_id === $this->tenant->id(), 404);

        return $this->data($this->row($auditLog, full: true));
    }

    private function row(AuditLog $log, bool $full = false): array
    {
        $data = [
            'id' => $log->id,
            'action' => $log->action,
            'actor' => ['id' => $log->actor_id, 'kind' => $log->actor_kind],
            'subject_type' => $log->subject_type,
            'subject_id' => $log->subject_id,
            'created_at' => $log->created_at->toIso8601String(),
            'row_hash' => 'sha256:'.$log->row_hash,
            'prev_hash' => 'sha256:'.$log->prev_hash,
        ];

        if ($full) {
            $data['payload'] = $log->payload;
            $data['on_behalf_of'] = $log->on_behalf_of;
        }

        return $data;
    }
}
