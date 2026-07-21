<?php

use App\Modules\Core\Models\NotificationPreference;
use App\Modules\Push\Models\PushDelivery;
use App\Modules\Push\Notifications\GateArrivalNotification;

require_once __DIR__.'/PushTestHelpers.php';

it('routes a toPush notification through the push channel to the device', function () {
    $driver = pushRecordingDriver();
    $user = makeUser('Chidinma');
    pushDevice($user);

    $user->notify(new GateArrivalNotification('Ada', 55210, 3));

    expect($driver->count())->toBe(1);
    $sent = $driver->last();
    expect($sent['title'])->toBe('Guest at the gate');
    expect($sent['data']['data']['route'])->toBe('/access/gate-logs/55210');
    expect($sent['data']['data']['category'])->toBe('access');

    expect(PushDelivery::where('status', PushDelivery::STATUS_SENT)->count())->toBe(1);
});

it('fans out to every registered device of the user', function () {
    $driver = pushRecordingDriver();
    $user = makeUser('Chidinma');
    pushDevice($user, 'tok-a', 'install-a');
    pushDevice($user, 'tok-b', 'install-b');

    $user->notify(new GateArrivalNotification('Ada', 1, 3));

    expect($driver->count())->toBe(2);
});

it('does not push to another user (no arbitrary push to others)', function () {
    $driver = pushRecordingDriver();
    $owner = makeUser('Owner');
    $other = makeUser('Mallory');
    pushDevice($owner, 'owner-tok', 'owner-install');
    pushDevice($other, 'mallory-tok', 'mallory-install');

    $owner->notify(new GateArrivalNotification('Ada', 1, 3));

    expect($driver->count())->toBe(1);
    expect($driver->last()['token'])->toBe('owner-tok');
});

it('suppresses a category the user has opted out of', function () {
    $driver = pushRecordingDriver();
    $user = makeUser('Chidinma');
    pushDevice($user);

    NotificationPreference::create([
        'user_id' => $user->id,
        'estate_id' => null,
        'categories' => ['access' => ['push' => false]],
    ]);

    $user->notify(new GateArrivalNotification('Ada', 1, 3));

    expect($driver->count())->toBe(0);
});

it('records nothing when the user has no device', function () {
    $driver = pushRecordingDriver();
    $user = makeUser('NoDevice');

    $user->notify(new GateArrivalNotification('Ada', 1, 3));

    expect($driver->count())->toBe(0);
    expect(PushDelivery::count())->toBe(0);
});
