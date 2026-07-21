<?php

use App\Modules\Core\Models\Approval;
use App\Modules\Core\Models\AuditLog;

function apprHeaders($user, $estate): array
{
    return array_merge(bearer($user), ['X-Estate-Id' => (string) $estate->id]);
}

it('lists the pending approvals inbox with a badge count', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    bindTenant($estate);
    Approval::create(['action' => 'notify_role', 'required_role' => 'estate_manager', 'payload' => []]);

    $this->withHeaders(apprHeaders($manager, $estate))->getJson('/api/v1/approvals')
        ->assertOk()->assertJsonPath('meta.badge_count', 1);
});

it('approves an item and audits the decision', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    bindTenant($estate);
    $approval = Approval::create(['action' => 'noop', 'required_role' => 'estate_manager', 'payload' => ['event' => []]]);

    $this->withHeaders(apprHeaders($manager, $estate))->postJson("/api/v1/approvals/{$approval->id}/approve")
        ->assertOk()->assertJsonPath('data.status', 'approved');

    expect(AuditLog::where('action', 'automation.approval_granted')->exists())->toBeTrue();
});

it('abuse: an approval marked requires_step_up is denied without a step-up window', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    bindTenant($estate);
    $approval = Approval::create([
        'action' => 'noop', 'required_role' => 'estate_manager', 'requires_step_up' => true, 'payload' => ['event' => []],
    ]);

    $this->withHeaders(apprHeaders($manager, $estate))->postJson("/api/v1/approvals/{$approval->id}/approve")
        ->assertStatus(403)->assertJsonPath('error.fields.step_up', 'required');
});

it('abuse: a resident cannot decide an approval', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');
    bindTenant($estate);
    $approval = Approval::create(['action' => 'noop', 'required_role' => 'estate_manager', 'payload' => []]);

    $this->withHeaders(apprHeaders($resident, $estate))->postJson("/api/v1/approvals/{$approval->id}/deny")
        ->assertStatus(403);
});
