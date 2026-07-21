<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Automation\ApprovalService;
use App\Modules\Core\Models\Approval;
use App\Modules\Core\Models\PersonalAccessToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Console Approvals inbox (PLAYBOOK 7A). Badge-counted, one-tap approve/deny, with
 * step-up enforced per-approval where SECURITY.md Section 3 demands it.
 */
class ApprovalController extends ApiController
{
    public function __construct(private ApprovalService $approvals) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Approval::class);

        $pending = Approval::where('status', 'pending')->orderBy('id')->get()
            ->map(fn (Approval $a) => $this->row($a))->values();

        return $this->data($pending, ['badge_count' => $pending->count()]);
    }

    public function approve(Request $request, Approval $approval): JsonResponse
    {
        $this->authorize('decide', $approval);

        if ($denied = $this->stepUpBlock($request, $approval)) {
            return $denied;
        }

        abort_unless($approval->isPending(), 409, 'Already decided.');

        $result = $this->approvals->approve($approval, $request->user(), $request->input('note'));

        return $this->data($this->row($result));
    }

    public function deny(Request $request, Approval $approval): JsonResponse
    {
        $this->authorize('decide', $approval);

        abort_unless($approval->isPending(), 409, 'Already decided.');

        $result = $this->approvals->deny($approval, $request->user(), $request->input('note'));

        return $this->data($this->row($result));
    }

    /** Per-approval step-up enforcement (SECURITY.md Section 3). */
    private function stepUpBlock(Request $request, Approval $approval): ?JsonResponse
    {
        if (! $approval->requires_step_up) {
            return null;
        }

        /** @var PersonalAccessToken|null $token */
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken && $token->isImpersonation()) {
            return $this->error('forbidden', 'Denied under impersonation.', ['step_up' => 'denied_under_impersonation'], 403);
        }

        if (! ($token instanceof PersonalAccessToken) || ! $token->isSteppedUp()) {
            return $this->error('forbidden', 'Step-up required.', ['step_up' => 'required'], 403);
        }

        return null;
    }

    private function row(Approval $a): array
    {
        return [
            'id' => $a->id,
            'action' => $a->action,
            'required_role' => $a->required_role,
            'requires_step_up' => $a->requires_step_up,
            'status' => $a->status,
            'decided_by' => $a->decided_by,
            'created_at' => $a->created_at->toIso8601String(),
        ];
    }
}
