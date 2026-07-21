<?php

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\OccupancyCreated;
use App\Modules\Core\Models\Approval;
use App\Modules\Core\Models\AutomationRule;
use App\Modules\Core\Models\AutomationRun;

it('fires a matching active rule and records a run with actor system', function () {
    $estate = makeEstate();
    bindTenant($estate);
    memberOf($estate, 'estate_manager');

    AutomationRule::create([
        'name' => 'notify on new occupancy', 'trigger' => 'occupancy.created',
        'actions' => [['type' => 'notify_role', 'role' => 'estate_manager', 'category' => 'access', 'title' => 'New occupancy']],
        'status' => 'active',
    ]);

    app(AutomationDispatcher::class)->dispatch(new OccupancyCreated($estate->id, ['occupancy_id' => 1, 'role' => 'tenant']));

    $run = AutomationRun::withoutEstateScope()->first();
    expect($run)->not->toBeNull()
        ->and($run->outcome)->toBe('completed')
        ->and($run->actor)->toBe('system');
});

it('does not fire a paused rule', function () {
    $estate = makeEstate();
    bindTenant($estate);

    AutomationRule::create(['name' => 'paused', 'trigger' => 'occupancy.created', 'actions' => [['type' => 'noop']], 'status' => 'paused']);

    app(AutomationDispatcher::class)->dispatch(new OccupancyCreated($estate->id, ['occupancy_id' => 1]));

    expect(AutomationRun::withoutEstateScope()->count())->toBe(0);
});

it('honors conditions: a non-matching payload records conditions_not_met', function () {
    $estate = makeEstate();
    bindTenant($estate);

    AutomationRule::create([
        'name' => 'only tenants', 'trigger' => 'occupancy.created',
        'conditions' => ['match' => 'all', 'rules' => [['field' => 'role', 'op' => 'eq', 'value' => 'tenant']]],
        'actions' => [['type' => 'noop']], 'status' => 'active',
    ]);

    app(AutomationDispatcher::class)->dispatch(new OccupancyCreated($estate->id, ['occupancy_id' => 1, 'role' => 'owner']));

    expect(AutomationRun::withoutEstateScope()->first()->outcome)->toBe('conditions_not_met');
});

it('creates an approval and defers a requires_approval action', function () {
    $estate = makeEstate();
    bindTenant($estate);

    AutomationRule::create([
        'name' => 'needs approval', 'trigger' => 'occupancy.created',
        'actions' => [['type' => 'notify_role', 'requires_approval' => true, 'approver_role' => 'estate_manager', 'requires_step_up' => false]],
        'status' => 'active',
    ]);

    app(AutomationDispatcher::class)->dispatch(new OccupancyCreated($estate->id, ['occupancy_id' => 1]));

    $run = AutomationRun::withoutEstateScope()->first();
    expect($run->outcome)->toBe('pending_approval')
        ->and(Approval::withoutEstateScope()->where('status', 'pending')->count())->toBe(1);
});

it('respects a throttle window and records the throttled re-fire', function () {
    $estate = makeEstate();
    bindTenant($estate);

    AutomationRule::create([
        'name' => 'throttled', 'trigger' => 'occupancy.created',
        'actions' => [['type' => 'noop']], 'status' => 'active', 'throttle_window' => 3600,
    ]);

    $dispatcher = app(AutomationDispatcher::class);
    $dispatcher->dispatch(new OccupancyCreated($estate->id, ['occupancy_id' => 1]));
    $dispatcher->dispatch(new OccupancyCreated($estate->id, ['occupancy_id' => 2]));

    expect(AutomationRun::withoutEstateScope()->where('outcome', 'throttled')->count())->toBe(1);
});
