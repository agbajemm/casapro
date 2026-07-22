<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\DeletionRequest;
use App\Modules\Core\Services\AnonymizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * NDPR admin anonymization flow (core.md 2.7). anonymize is step-up gated
 * (RequireStepUp) and audited.
 */
class DataSubjectController extends ApiController
{
    public function __construct(private AnonymizationService $anonymizer) {}

    public function index(Request $request): JsonResponse
    {
        // Function-level authorization (QA-001): NDPR deletion-request review is
        // estate_admin-only per DataSubjectPolicy@viewAny (core.md 2.7).
        $this->authorize('viewAny', DeletionRequest::class);

        $rows = DeletionRequest::where('status', 'pending')->orderBy('id')->get()
            ->map(fn ($r) => [
                'request_id' => $r->id,
                'user_id' => $r->user_id,
                'status' => $r->status,
                'created_at' => $r->created_at->toIso8601String(),
            ])
            ->values();

        return $this->data($rows);
    }

    public function anonymize(Request $request, DeletionRequest $request_row): JsonResponse
    {
        // Function-level authorization (QA-001): estate_admin-only per
        // DataSubjectPolicy@anonymize (core.md 2.7), independent of the step-up gate.
        $this->authorize('anonymize', $request_row);

        abort_unless($request_row->status === 'pending', 409, 'Already handled.');

        $result = $this->anonymizer->anonymize($request_row, $request->user());

        return $this->data([
            'request_id' => $result->id,
            'status' => 'anonymized',
            'pseudonym' => $result->pseudonym,
            'preserved' => ['wallet', 'invoices', 'payments', 'deposits', 'audit_logs'],
            'anonymized_at' => $result->handled_at->toIso8601String(),
        ]);
    }
}
