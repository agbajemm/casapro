<?php

use App\Modules\Core\Models\AuditLog;

function roleHeaders($user, $estate): array
{
    return array_merge(bearer($user), ['X-Estate-Id' => (string) $estate->id]);
}

it('grants a role after step-up and audits it', function () {
    $estate = makeEstate();
    $admin = memberOf($estate, 'estate_admin');
    $target = memberOf($estate, 'resident');
    $headers = roleHeaders($admin, $estate);

    $this->withHeaders($headers)->postJson('/api/v1/auth/step-up', ['method' => 'password', 'code' => 'CorrectHorse!9'])->assertOk();

    $this->withHeaders($headers)->postJson("/api/v1/estates/current/members/{$target->id}/roles", ['role' => 'accountant'])
        ->assertCreated()->assertJsonPath('data.roles', fn ($roles) => in_array('accountant', $roles, true));

    expect(AuditLog::where('action', 'role.granted')->where('actor_id', $admin->id)->exists())->toBeTrue();
});

it('abuse: role grant is denied without a step-up window', function () {
    $estate = makeEstate();
    $admin = memberOf($estate, 'estate_admin');
    $target = memberOf($estate, 'resident');

    $this->withHeaders(roleHeaders($admin, $estate))
        ->postJson("/api/v1/estates/current/members/{$target->id}/roles", ['role' => 'accountant'])
        ->assertStatus(403)->assertJsonPath('error.fields.step_up', 'required');
});

it('abuse: a manager (not admin) cannot grant roles', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    $target = memberOf($estate, 'resident');
    $headers = roleHeaders($manager, $estate);

    $this->withHeaders($headers)->postJson('/api/v1/auth/step-up', ['method' => 'password', 'code' => 'CorrectHorse!9'])->assertOk();

    $this->withHeaders($headers)->postJson("/api/v1/estates/current/members/{$target->id}/roles", ['role' => 'accountant'])
        ->assertStatus(403);
});
