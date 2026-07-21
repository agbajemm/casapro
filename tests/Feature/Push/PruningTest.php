<?php

use App\Modules\Core\Models\UserDevice;
use App\Modules\Push\Models\PushDelivery;
use App\Modules\Push\Notifications\GateArrivalNotification;

require_once __DIR__.'/PushTestHelpers.php';

it('prunes a device whose token the provider reports invalid', function () {
    $driver = pushRecordingDriver();
    $user = makeUser('Chidinma');
    $good = pushDevice($user, 'good-tok', 'good-install');
    $stale = pushDevice($user, 'stale-tok', 'stale-install');

    // The provider will reject the stale token as unregistered.
    $driver->markInvalid('stale-tok');

    $user->notify(new GateArrivalNotification('Ada', 55210, 3));

    // The stale device row is deleted; the good one remains.
    expect(UserDevice::find($stale->id))->toBeNull();
    expect(UserDevice::find($good->id))->not->toBeNull();

    // A pruned row is logged, and the good device got a sent row.
    expect(PushDelivery::where('status', PushDelivery::STATUS_PRUNED)->count())->toBe(1);
    expect(PushDelivery::where('status', PushDelivery::STATUS_SENT)->count())->toBe(1);

    $pruned = PushDelivery::where('status', PushDelivery::STATUS_PRUNED)->first();
    expect($pruned->provider_error)->toBe('token_unregistered');
});
