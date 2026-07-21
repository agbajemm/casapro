<?php

use App\Modules\Core\Models\AuditLog;

it('abuse: impersonation start is denied without a step-up window', function () {
    $hq = makeHqAdmin();
    $estate = makeEstate();
    $target = memberOf($estate, 'resident');

    $this->withHeaders(bearer($hq))->postJson('/api/v1/hq/impersonation/start', [
        'estate_id' => $estate->id, 'user_id' => $target->id, 'reason' => 'support #1',
    ])->assertStatus(403)->assertJsonPath('error.fields.step_up', 'required');
});

it('starts impersonation after step-up and audits both edges with the real actor', function () {
    $hq = makeHqAdmin();
    $estate = makeEstate();
    $target = memberOf($estate, 'resident');
    $headers = bearer($hq);

    $this->withHeaders($headers)->postJson('/api/v1/auth/step-up', ['method' => 'password', 'code' => 'CorrectHorse!9'])->assertOk();

    $start = $this->withHeaders($headers)->postJson('/api/v1/hq/impersonation/start', [
        'estate_id' => $estate->id, 'user_id' => $target->id, 'reason' => 'billing support #5521',
    ])->assertCreated()->assertJsonPath('data.acting_as.id', $target->id);

    // The impersonation token carries impersonated_by (attribution to real actor).
    expect(AuditLog::where('action', 'impersonation.started')->where('actor_id', $hq->id)->where('on_behalf_of', $target->id)->exists())->toBeTrue();

    $this->withHeaders($headers)->postJson('/api/v1/hq/impersonation/stop', [
        'estate_id' => $estate->id, 'user_id' => $target->id,
    ])->assertOk();

    expect(AuditLog::where('action', 'impersonation.stopped')->where('actor_id', $hq->id)->exists())->toBeTrue();
});
