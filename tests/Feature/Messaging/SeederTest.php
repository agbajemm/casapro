<?php

use App\Modules\Messaging\Database\Seeders\MessagingSeeder;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Models\MessageMention;
use App\Modules\Messaging\Models\MessageReport;

it('seeds the General + Tower A channels and a lively conversation', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    (new MessagingSeeder)->run();

    $general = Channel::where('type', 'estate')->where('name', 'General')->first();
    $tower = Channel::where('type', 'building')->where('name', 'Tower A')->first();

    expect($general)->not->toBeNull();
    expect($tower)->not->toBeNull();

    // Auto memberships were created for residents and the manager.
    expect(ChannelMember::where('channel_id', $general->id)->count())->toBeGreaterThanOrEqual(4);

    // A pinned message, a structured mention, reactions, and a reported message.
    expect(Message::where('channel_id', $general->id)->whereNotNull('pinned_at')->exists())->toBeTrue();
    expect(MessageMention::where('is_everyone', true)->exists())->toBeTrue();
    expect(MessageMention::where('is_everyone', false)->whereNotNull('mentioned_user_id')->exists())->toBeTrue();
    expect(MessageReport::where('status', 'open')->exists())->toBeTrue();
});

it('is idempotent when run twice', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    (new MessagingSeeder)->run();
    $count = Message::count();
    (new MessagingSeeder)->run();

    expect(Message::count())->toBe($count);
});
