<?php

use App\Modules\Core\Console\ApprovalsNudgeCommand;
use App\Modules\Core\Models\Approval;
use App\Modules\Core\Models\Notification;
use Illuminate\Contracts\Console\Kernel;

beforeEach(function () {
    app(Kernel::class)->registerCommand(app(ApprovalsNudgeCommand::class));
});

it('nudges the required-role approvers when the SLA has elapsed and advances the next nudge', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    bindTenant($estate);

    $approval = Approval::create([
        'action' => 'notify_role',
        'required_role' => 'estate_manager',
        'payload' => [],
        'sla_nudge_at' => now()->subHour(),
    ]);

    $this->artisan('approvals:nudge')->assertSuccessful();

    expect(Notification::where('user_id', $manager->id)->where('title', 'Approval awaiting your decision')->count())->toBe(1)
        ->and($approval->fresh()->sla_nudge_at->isFuture())->toBeTrue();
});

it('does not nudge an approval whose SLA has not elapsed', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    bindTenant($estate);

    Approval::create([
        'action' => 'noop',
        'required_role' => 'estate_manager',
        'payload' => [],
        'sla_nudge_at' => now()->addDay(),
    ]);

    $this->artisan('approvals:nudge')->assertSuccessful();

    expect(Notification::where('user_id', $manager->id)->count())->toBe(0);
});
