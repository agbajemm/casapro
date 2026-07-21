<?php

namespace App\Modules\Core\Automation;

use App\Models\User;
use App\Modules\Core\Automation\Actions\ActionContext;
use App\Modules\Core\Automation\Events\AutomationEvent;
use App\Modules\Core\Models\Approval;
use App\Modules\Core\Models\AutomationRule;
use App\Modules\Core\Services\AuditWriter;

/**
 * Executes the deferred action when an approval is granted, or closes it on deny
 * (PLAYBOOK 7A). Step-up enforcement for approvals that demand it happens in the
 * controller (RequireStepUp); this service assumes authorization already passed.
 */
class ApprovalService
{
    public function __construct(private ActionRegistry $actions, private AuditWriter $audit) {}

    public function approve(Approval $approval, User $decider, ?string $note = null): Approval
    {
        $params = $approval->payload ?? [];
        $eventSnapshot = $params['event'] ?? [];

        // Reconstruct a lightweight context so the deferred handler can run.
        $event = new class($approval->estate_id, $eventSnapshot) extends AutomationEvent
        {
            public static function trigger(): string
            {
                return 'approval.executed';
            }
        };
        $rule = AutomationRule::withoutEstateScope()->find(
            optional($approval->automationRun ?? null)->automation_rule_id
        ) ?? new AutomationRule(['estate_id' => $approval->estate_id, 'name' => 'approval', 'trigger' => 'approval.executed']);

        $this->actions->run($approval->action, $params, new ActionContext($approval->estate_id, $event, $rule));

        $approval->forceFill([
            'status' => 'approved',
            'decided_by' => $decider->id,
            'decision_note' => $note,
            'decided_at' => now(),
        ])->save();

        $this->audit->write(
            action: 'automation.approval_granted',
            estateId: $approval->estate_id,
            actorId: $decider->id,
            actorKind: 'user',
            subjectType: 'approval',
            subjectId: $approval->id,
            payload: ['action' => $approval->action],
        );

        return $approval;
    }

    public function deny(Approval $approval, User $decider, ?string $note = null): Approval
    {
        $approval->forceFill([
            'status' => 'denied',
            'decided_by' => $decider->id,
            'decision_note' => $note,
            'decided_at' => now(),
        ])->save();

        $this->audit->write(
            action: 'automation.approval_denied',
            estateId: $approval->estate_id,
            actorId: $decider->id,
            actorKind: 'user',
            subjectType: 'approval',
            subjectId: $approval->id,
            payload: ['action' => $approval->action],
        );

        return $approval;
    }
}
