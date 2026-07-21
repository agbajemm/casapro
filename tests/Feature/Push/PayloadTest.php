<?php

use App\Modules\Push\Enums\PushCategory;
use App\Modules\Push\Support\PushEnvelope;
use App\Modules\Push\Templates\PushTemplates;

it('builds the exact FCM data payload the contract pins', function () {
    $message = PushTemplates::gateArrival('Chidinma', 55210, 3);
    $payload = (new PushEnvelope($message))->toArray();

    expect($payload['notification'])->toBe([
        'title' => 'Guest at the gate',
        'body' => 'Your guest Chidinma has arrived.',
    ]);

    expect($payload['data']['route'])->toBe('/access/gate-logs/55210');
    expect($payload['data']['estate_id'])->toBe('3');
    expect($payload['data']['category'])->toBe('access');
    expect($payload['data']['collapse_key'])->toBe('gate-arrival-55210');

    expect($payload['android']['notification']['channel_id'])->toBe('access');
    expect($payload['android']['collapse_key'])->toBe('gate-arrival-55210');
    expect($payload['android']['ttl'])->toBe('1800s');

    expect($payload['apns']['headers']['apns-collapse-id'])->toBe('gate-arrival-55210');
    expect($payload['apns']['payload']['aps']['thread-id'])->toBe('access');
    expect($payload['apns']['headers'])->toHaveKey('apns-expiration');
});

it('applies category TTLs from the B4 table', function () {
    expect(PushCategory::Access->defaultTtl())->toBe(1800);
    expect(PushCategory::Community->defaultTtl())->toBe(3600);
    expect(PushCategory::Money->defaultTtl())->toBeNull();
    expect(PushCategory::Operations->defaultTtl())->toBeNull();
    expect(PushCategory::Stay->defaultTtl())->toBeNull();
    expect(PushCategory::Announcements->defaultTtl())->toBeNull();
});

it('omits the ttl header for long-lived categories', function () {
    $payload = (new PushEnvelope(PushTemplates::receiptReady(88, 3)))->toArray();

    expect($payload['android'])->not->toHaveKey('ttl');
    expect($payload['apns']['headers'])->not->toHaveKey('apns-expiration');
});

it('narrows community previews by preview level', function () {
    $full = PushTemplates::channelMessages('General', 5, 3, 'full', 'Ada', 3);
    $sender = PushTemplates::channelMessages('General', 5, 3, 'sender', 'Ada', 3);
    $generic = PushTemplates::channelMessages('General', 5, 3, 'generic', 'Ada', 3);

    expect($full->getBody())->toContain('General');
    expect($sender->getBody())->toContain('3 new messages');
    expect($generic->getBody())->toBe('3 new messages');
});
