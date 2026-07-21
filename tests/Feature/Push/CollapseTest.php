<?php

use App\Modules\Push\Services\PushDispatcher;
use App\Modules\Push\Templates\PushTemplates;
use Carbon\CarbonImmutable;

require_once __DIR__.'/PushTestHelpers.php';

afterEach(fn () => CarbonImmutable::setTestNow());

it('groups a channel-message burst under one collapse key', function () {
    // Daytime so community (non-urgent) is delivered live, not held.
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-20 12:00:00', 'UTC'));

    $driver = pushRecordingDriver();
    $user = makeUser('Femi');
    pushDevice($user);

    foreach ([1, 2, 3] as $n) {
        app(PushDispatcher::class)->dispatch(
            $user,
            PushTemplates::channelMessages('General', 5, $n, 'sender', 'Ada', 3),
            "msg-{$n}",
        );
    }

    $keys = $driver->collapseKeys();
    expect($keys)->toHaveCount(3);
    expect(array_unique($keys))->toBe(['channel-5']); // one visible notification per channel
});

it('gives reactions their own coalesced collapse key', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-07-20 12:00:00', 'UTC'));

    $driver = pushRecordingDriver();
    $user = makeUser('Femi');
    pushDevice($user);

    app(PushDispatcher::class)->dispatch($user, PushTemplates::reactionCoalesced('General', 5, 4, 3), 'react-1');

    expect($driver->last()['data']['data']['collapse_key'])->toBe('reactions-5');
});
