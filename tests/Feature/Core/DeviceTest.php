<?php

use App\Modules\Core\Models\DeletionRequest;
use App\Modules\Core\Models\UserDevice;
use App\Modules\Core\Services\AnonymizationService;

it('upserts a device by install id so a token rotation swaps the token, not a new row', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');
    $headers = bearer($resident);

    $this->withHeaders($headers)->postJson('/api/v1/me/devices', [
        'fcm_token' => 'token-old', 'device_install_id' => 'install-1', 'platform' => 'android',
    ])->assertCreated();

    // onTokenRefresh: same install id, new token.
    $this->withHeaders($headers)->postJson('/api/v1/me/devices', [
        'fcm_token' => 'token-new', 'device_install_id' => 'install-1', 'platform' => 'android',
    ])->assertCreated();

    $devices = UserDevice::where('user_id', $resident->id)->get();
    expect($devices)->toHaveCount(1)
        ->and($devices->first()->fcm_token)->toBe('token-new');
});

it('lists only the caller own devices', function () {
    $estate = makeEstate();
    $mine = memberOf($estate, 'resident');
    $other = memberOf($estate, 'resident');

    $this->withHeaders(bearer($mine))->postJson('/api/v1/me/devices', ['fcm_token' => 'a', 'device_install_id' => 'i-a'])->assertCreated();
    $this->withHeaders(bearer($other))->postJson('/api/v1/me/devices', ['fcm_token' => 'b', 'device_install_id' => 'i-b'])->assertCreated();

    $this->withHeaders(bearer($mine))->getJson('/api/v1/me/devices')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.device_install_id', 'i-a');
});

it('does not mint a device row for a non-occupant (staff)', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');

    $this->withHeaders(bearer($manager))->postJson('/api/v1/me/devices', [
        'fcm_token' => 'staff-token', 'device_install_id' => 'staff-install',
    ])->assertOk()->assertJsonPath('data.registered', false);

    expect(UserDevice::where('user_id', $manager->id)->count())->toBe(0);
});

it('destroys the device registry on NDPR anonymization', function () {
    $estate = makeEstate();
    bindTenant($estate);
    $resident = memberOf($estate, 'resident');
    UserDevice::create(['user_id' => $resident->id, 'fcm_token' => 'x', 'device_install_id' => 'i-x', 'last_seen_at' => now()]);

    $requestRow = DeletionRequest::create(['user_id' => $resident->id, 'estate_id' => $estate->id, 'status' => 'pending']);
    app(AnonymizationService::class)->anonymize($requestRow, memberOf($estate, 'estate_admin'));

    expect(UserDevice::where('user_id', $resident->id)->count())->toBe(0);
});

it('lists devices among the NDPR data-export includes', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');
    $headers = bearer($user);

    $this->withHeaders($headers)->postJson('/api/v1/auth/step-up', ['method' => 'password', 'code' => 'CorrectHorse!9'])->assertOk();
    $this->withHeaders($headers)->postJson('/api/v1/me/data-export')->assertStatus(202);

    $this->withHeaders($headers)->getJson('/api/v1/me/data-export')
        ->assertOk()->assertJsonPath('data.includes', fn ($includes) => in_array('devices', $includes, true));
});
