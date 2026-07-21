<?php

namespace App\Modules\Core\Automation;

use App\Modules\Core\Automation\Actions\ActionContext;
use App\Modules\Core\Automation\Events\AutomationEvent;
use App\Modules\Core\Models\Approval;
use App\Modules\Core\Models\AutomationRule;
use App\Modules\Core\Models\AutomationRun;

/**
 * The domain event bus (PLAYBOOK 7A). Downstream builders fire typed events:
 *
 *   app(AutomationDispatcher::class)->dispatch(new OccupancyClosed($estateId, [...]));
 *
 * For each active rule matching the event's dotted trigger in the event's estate,
 * conditions are evaluated and actions executed. Every firing is recorded in
 * automation_runs (actor "system"); actions marked requires_approval create an
 * Approval inbox item and defer execution.
 */
class AutomationDispatcher
{
    public function __construct(
        private ActionRegistry $actions,
        private ConditionEvaluator $conditions,
    ) {}

    /**
     * @return array<int,AutomationRun> the runs recorded (one per matched rule)
     */
    public function dispatch(AutomationEvent $event): array
    {
        $trigger = $event::trigger();

        $rules = AutomationRule::withoutEstateScope()
            ->where('estate_id', $event->estateId)
            ->where('trigger', $trigger)
            ->where('status', 'active')
            ->get();

        $runs = [];
        foreach ($rules as $rule) {
            $runs[] = $this->applyRule($rule, $event, $trigger);
        }

        return $runs;
    }

    private function applyRule(AutomationRule $rule, AutomationEvent $event, string $trigger): AutomationRun
    {
        // Throttle window: skip a re-fire inside the window, but still record it.
        if ($this->isThrottled($rule)) {
            return $this->record($rule, $event, $trigger, [], 'throttled');
        }

        if (! $this->conditions->passes($rule->conditions, $event->payload)) {
            return $this->record($rule, $event, $trigger, [], 'conditions_not_met');
        }

        $executed = [];
        $outcome = 'completed';
        $context = new ActionContext($event->estateId, $event, $rule);

        foreach ($rule->actions ?? [] as $action) {
            if ($action['requires_approval'] ?? false) {
                $executed[] = ['type' => $action['type'] ?? 'unknown', 'status' => 'pending_approval'];
                $outcome = 'pending_approval';

                continue;
            }

            $executed[] = $this->actions->run($action['type'] ?? 'noop', $action, $context);
        }

        $rule->forceFill(['last_fired_at' => now()])->save();

        $run = $this->record($rule, $event, $trigger, $executed, $outcome);

        // Materialize approval inbox items for any deferred actions.
        foreach ($rule->actions ?? [] as $action) {
            if ($action['requires_approval'] ?? false) {
                $this->createApproval($rule, $run, $action, $event);
            }
        }

        return $run;
    }

    private function isThrottled(AutomationRule $rule): bool
    {
        if (! $rule->throttle_window || ! $rule->last_fired_at) {
            return false;
        }

        return $rule->last_fired_at->addSeconds($rule->throttle_window)->isFuture();
    }

    private function createApproval(AutomationRule $rule, AutomationRun $run, array $action, AutomationEvent $event): void
    {
        Approval::withoutEstateScope()->create([
            'estate_id' => $event->estateId,
            'automation_run_id' => $run->id,
            'action' => $action['type'] ?? 'unknown',
            'payload' => array_merge($action, ['event' => $event->snapshot()]),
            'required_role' => $action['approver_role'] ?? 'estate_manager',
            'requires_step_up' => (bool) ($action['requires_step_up'] ?? false),
            'sla_nudge_at' => now()->addHours((int) ($action['sla_hours'] ?? 24)),
        ]);
    }

    private function record(AutomationRule $rule, AutomationEvent $event, string $trigger, array $executed, string $outcome): AutomationRun
    {
        return AutomationRun::withoutEstateScope()->create([
            'estate_id' => $event->estateId,
            'automation_rule_id' => $rule->id,
            'trigger' => $trigger,
            'trigger_snapshot' => $event->snapshot(),
            'actions_executed' => $executed,
            'outcome' => $outcome,
            'actor' => 'system',
        ]);
    }
}
