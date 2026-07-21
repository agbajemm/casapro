<?php

use App\Modules\Core\Models\UserTwoFactor;
use App\Modules\Core\Services\TotpService;

it('enrolls, confirms, and issues one-time recovery codes', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');
    $headers = bearer($user);

    $enroll = $this->withHeaders($headers)->postJson('/api/v1/me/2fa/enroll')
        ->assertOk()->assertJsonStructure(['data' => ['secret', 'otpauth_uri', 'status']]);

    $secret = $enroll->json('data.secret');
    $code = app(TotpService::class)->currentCode($secret);

    $this->withHeaders($headers)->postJson('/api/v1/me/2fa/confirm', ['code' => $code])
        ->assertOk()
        ->assertJsonPath('data.totp_enabled', true)
        ->assertJsonStructure(['data' => ['recovery_codes']]);

    expect(UserTwoFactor::where('user_id', $user->id)->first()->isConfirmed())->toBeTrue();
});

it('abuse: rejects confirmation with a wrong TOTP code', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');
    $headers = bearer($user);

    $this->withHeaders($headers)->postJson('/api/v1/me/2fa/enroll')->assertOk();

    $this->withHeaders($headers)->postJson('/api/v1/me/2fa/confirm', ['code' => '000000'])
        ->assertStatus(422);
});

it('disable requires a fresh step-up window', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');
    $headers = bearer($user);

    // No step-up: denied.
    $this->withHeaders($headers)->postJson('/api/v1/me/2fa/disable')
        ->assertStatus(403)->assertJsonPath('error.fields.step_up', 'required');
});
