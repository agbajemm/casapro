<?php

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\NotificationPreference;
use App\Modules\Core\Models\UserDevice;
use App\Modules\Push\Database\Seeders\PushSeeder;
use App\Modules\Push\Models\PushDelivery;
use App\Modules\Push\Models\PushHeldItem;

function seedHarborBase(): void
{
    Estate::firstOrCreate(['slug' => 'harbor-point'], [
        'name' => 'Harbor Point Residences', 'type' => 'high_rise', 'plan_id' => testPlan()->id, 'status' => 'active',
    ]);

    foreach ([
        'resident1@harborpoint.test', 'resident2@harborpoint.test',
        'resident3@harborpoint.test', 'stayer@harborpoint.test',
    ] as $email) {
        User::firstOrCreate(['email' => $email], [
            'name' => $email, 'password' => 'x', 'locale' => 'en',
        ]);
    }
}

it('seeds devices, deliveries, preferences, and a held item', function () {
    seedHarborBase();

    (new PushSeeder)->run();

    expect(UserDevice::count())->toBeGreaterThanOrEqual(4);
    expect(PushDelivery::where('status', 'sent')->exists())->toBeTrue();
    expect(PushDelivery::where('status', 'held')->exists())->toBeTrue();
    expect(PushDelivery::where('status', 'pruned')->exists())->toBeTrue();
    expect(PushHeldItem::whereNull('released_at')->exists())->toBeTrue();

    // Femi has generic previews; Ngozi is in quiet hours.
    $femi = User::where('email', 'resident2@harborpoint.test')->first();
    $ngozi = User::where('email', 'resident3@harborpoint.test')->first();
    expect(NotificationPreference::where('user_id', $femi->id)->first()->preview_level)->toBe('generic');
    expect(NotificationPreference::where('user_id', $ngozi->id)->first()->quiet_hours['enabled'])->toBeTrue();
});

it('is idempotent on a second run', function () {
    seedHarborBase();

    (new PushSeeder)->run();
    $devices = UserDevice::count();
    $deliveries = PushDelivery::count();

    (new PushSeeder)->run();

    expect(UserDevice::count())->toBe($devices);
    expect(PushDelivery::count())->toBe($deliveries);
});
