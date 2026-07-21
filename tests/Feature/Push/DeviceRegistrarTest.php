<?php

use App\Modules\Core\Models\UserDevice;
use App\Modules\Push\Services\DeviceRegistrar;

it('rotates the token on the existing device row, not a duplicate', function () {
    $estate = makeEstate();
    $user = memberOf($estate, 'resident');
    $registrar = app(DeviceRegistrar::class);

    $first = $registrar->register($user, [
        'fcm_token' => 'token-old', 'device_install_id' => 'device-xyz',
        'platform' => 'android', 'model' => 'Tecno CH9', 'app_version' => '1.4.0',
    ]);

    // onTokenRefresh: same install id, new token.
    $second = $registrar->register($user, [
        'fcm_token' => 'token-new', 'device_install_id' => 'device-xyz',
        'platform' => 'android', 'model' => 'Tecno CH9', 'app_version' => '1.4.1',
    ]);

    expect($second->id)->toBe($first->id);
    expect(UserDevice::where('user_id', $user->id)->count())->toBe(1);
    expect($second->fresh()->fcm_token)->toBe('token-new');
});

it('mints no device for a non-occupant (staff/admin have no push)', function () {
    $estate = makeEstate();
    $staff = memberOf($estate, 'estate_manager');
    $registrar = app(DeviceRegistrar::class);

    $device = $registrar->register($staff, [
        'fcm_token' => 'staff-tok', 'device_install_id' => 'staff-install', 'platform' => 'android',
    ]);

    expect($device)->toBeNull();
    expect(UserDevice::where('user_id', $staff->id)->count())->toBe(0);
});

it('registers a device for an occupant', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');
    $registrar = app(DeviceRegistrar::class);

    $device = $registrar->register($resident, [
        'fcm_token' => 'res-tok', 'device_install_id' => 'res-install', 'platform' => 'ios',
    ]);

    expect($device)->not->toBeNull();
    expect($device->platform)->toBe('ios');
});
