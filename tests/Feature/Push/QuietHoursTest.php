<?php

use App\Modules\Push\Models\PushDelivery;
use App\Modules\Push\Models\PushHeldItem;
use App\Modules\Push\Services\MorningSummaryService;
use App\Modules\Push\Services\PushDispatcher;
use App\Modules\Push\Templates\PushTemplates;
use Carbon\CarbonImmutable;

require_once __DIR__.'/PushTestHelpers.php';

afterEach(fn () => CarbonImmutable::setTestNow());

it('holds a non-urgent push generated inside quiet hours', function () {
    // 22:00 UTC == 23:00 Africa/Lagos, inside the default 22:00-07:00 window.
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-20 22:00:00', 'UTC'));

    $driver = pushRecordingDriver();
    $user = makeUser('Ngozi');
    pushDevice($user);

    app(PushDispatcher::class)->dispatch($user, PushTemplates::receiptReady(88, 3), 'nid-money');

    expect($driver->count())->toBe(0);
    expect(PushHeldItem::where('user_id', $user->id)->whereNull('released_at')->count())->toBe(1);
    expect(PushDelivery::where('status', PushDelivery::STATUS_HELD)->count())->toBe(1);
});

it('lets the urgent set bypass quiet hours', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-20 22:00:00', 'UTC'));

    $driver = pushRecordingDriver();
    $user = makeUser('Ngozi');
    pushDevice($user);

    app(PushDispatcher::class)->dispatch($user, PushTemplates::gateArrival('Ada', 55210, 3), 'nid-gate');

    expect($driver->count())->toBe(1);
    expect(PushHeldItem::count())->toBe(0);
});

it('delivers a non-urgent push live outside quiet hours', function () {
    // 12:00 UTC == 13:00 Africa/Lagos, outside the window.
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-20 12:00:00', 'UTC'));

    $driver = pushRecordingDriver();
    $user = makeUser('Ngozi');
    pushDevice($user);

    app(PushDispatcher::class)->dispatch($user, PushTemplates::receiptReady(88, 3), 'nid-money');

    expect($driver->count())->toBe(1);
    expect(PushHeldItem::count())->toBe(0);
});

it('coalesces held items into one morning summary at window end', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-20 22:00:00', 'UTC'));

    $driver = pushRecordingDriver();
    $user = makeUser('Ngozi');
    pushDevice($user);

    app(PushDispatcher::class)->dispatch($user, PushTemplates::receiptReady(88, 3), 'nid-1');
    app(PushDispatcher::class)->dispatch($user, PushTemplates::ticketStatus(33, 'in progress', 3), 'nid-2');

    expect($driver->count())->toBe(0);
    expect(PushHeldItem::whereNull('released_at')->count())->toBe(2);

    // Morning: outside the window, the summary sweep runs.
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-20 07:00:00', 'UTC')); // 08:00 Lagos

    $summarized = app(MorningSummaryService::class)->run();

    expect($summarized)->toBe(1);
    expect($driver->count())->toBe(1);
    expect($driver->last()['title'])->toBe('Overnight updates');
    expect($driver->last()['body'])->toContain('2 updates');
    expect(PushHeldItem::whereNull('released_at')->count())->toBe(0);
    expect(PushDelivery::where('status', PushDelivery::STATUS_SUMMARY)->count())->toBe(1);
});
