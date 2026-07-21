<?php

namespace App\Modules\Core\Console;

use App\Modules\Core\Models\Approval;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\NotificationWriter;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;

/**
 * php artisan approvals:nudge  (PLAYBOOK 7A, Approval SLA auto-nudge).
 *
 * Sweeps every estate for pending approvals whose SLA has elapsed and nudges the
 * members holding the required role, then advances the next nudge time so the
 * reminder repeats on a cadence rather than every run. Scheduled hourly by
 * ScheduleRegistrar; the orchestrator wires the registration line. Tenant-safe:
 * the context is bound per estate rather than reading across the scope.
 */
class ApprovalsNudgeCommand extends Command
{
    protected $signature = 'approvals:nudge';

    protected $description = 'Nudge approvers about pending approvals past their SLA.';

    public function handle(TenantContext $tenant, NotificationWriter $notifications): int
    {
        $nudged = 0;

        foreach (Estate::query()->get() as $estate) {
            $tenant->set($estate);

            $due = Approval::where('status', 'pending')
                ->whereNotNull('sla_nudge_at')
                ->where('sla_nudge_at', '<=', now())
                ->get();

            foreach ($due as $approval) {
                $members = $estate->members()
                    ->wherePivot('role', $approval->required_role)
                    ->wherePivot('status', 'active')
                    ->get();

                foreach ($members as $member) {
                    $notifications->push(
                        $member,
                        'community',
                        'Approval awaiting your decision',
                        "An automated action ({$approval->action}) is waiting for your approval.",
                        'casapro://approvals/'.$approval->id,
                        $estate->id,
                    );
                }

                // Advance the next nudge so the reminder repeats on a cadence.
                $approval->forceFill(['sla_nudge_at' => now()->addDay()])->save();
                $nudged++;
            }

            $tenant->clear();
        }

        $this->info("Nudged {$nudged} pending approval(s).");

        return self::SUCCESS;
    }
}
