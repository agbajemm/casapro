<?php

it('denies a step-up action without a fresh step-up window', function () {
    $user = makeUser('Ada', testPassword());

    $this->withHeaders(bearer($user))
        ->postJson('/api/v1/me/data-export')
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');
});

it('arms a 5-minute window and then allows the step-up action', function () {
    $user = makeUser('Ada', testPassword());
    $headers = bearer($user);

    $this->withHeaders($headers)->postJson('/api/v1/auth/step-up', [
        'method' => 'password', 'code' => testPassword(),
    ])->assertOk()->assertJsonStructure(['data' => ['stepped_up_until']]);

    $this->withHeaders($headers)->postJson('/api/v1/me/data-export')->assertStatus(202);
});

it('abuse: denies step-up actions under an impersonation token regardless of window', function () {
    $target = makeUser('Ada', testPassword());

    // Mint an impersonation token that is (wrongly) also stepped up.
    $token = $target->createToken('imp', ['*']);
    $token->accessToken->forceFill([
        'impersonated_by' => 999,
        'stepped_up_until' => now()->addMinutes(5),
    ])->save();

    $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken])
        ->postJson('/api/v1/me/data-export')
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'denied_under_impersonation');
});

it('rejects a wrong step-up code', function () {
    $user = makeUser('Ada', testPassword());

    $this->withHeaders(bearer($user))->postJson('/api/v1/auth/step-up', [
        'method' => 'password', 'code' => 'not-the-password',
    ])->assertStatus(403)->assertJsonPath('error.fields.step_up', 'failed');
});
