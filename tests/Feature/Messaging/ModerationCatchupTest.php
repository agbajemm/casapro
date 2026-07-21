<?php

use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Models\MessageReport;

require_once __DIR__.'/MessagingHelpers.php';

it('reports a message into the moderation queue and lets a manager see it', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'spam advert');

    $this->withHeaders(msg_headers($w['bob'], $w['estate']))
        ->postJson("/api/v1/messages/{$msg->id}/report", ['data' => ['reason' => 'Spam']])
        ->assertCreated()
        ->assertJsonPath('data.status', 'open');

    expect(MessageReport::where('message_id', $msg->id)->count())->toBe(1);

    $this->app['auth']->forgetGuards();

    $this->withHeaders(msg_headers($w['admin'], $w['estate']))
        ->getJson('/api/v1/moderation/reports?status=open')
        ->assertOk()
        ->assertJsonPath('data.0.message_id', $msg->id);
});

it('degrades catch-up to ai_disabled with no API key', function () {
    $w = msg_world();
    msg_post($w['general'], $w['bob'], 'you missed this');

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/catch-up")
        ->assertOk()
        ->assertJsonPath('data.status', 'ai_disabled');
});

it('ignores a read-pointer advance to a lower id', function () {
    $w = msg_world();
    $m1 = msg_post($w['general'], $w['bob'], 'one');
    $m2 = msg_post($w['general'], $w['bob'], 'two');

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/read", ['data' => ['last_read_message_id' => $m2->id]])
        ->assertOk();

    // A lower id must be ignored (no unread manipulation).
    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/read", ['data' => ['last_read_message_id' => $m1->id]])
        ->assertOk();

    $member = ChannelMember::where('channel_id', $w['general']->id)->where('user_id', $w['alice']->id)->first();
    expect($member->last_read_message_id)->toBe($m2->id);
});

it('lets a channel admin pin a message and set slow mode', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'pin me');

    $this->withHeaders(msg_headers($w['admin'], $w['estate']))
        ->postJson("/api/v1/messages/{$msg->id}/pin", ['data' => ['pinned' => true]])
        ->assertOk()
        ->assertJsonPath('data.pinned_at', fn ($v) => $v !== null);

    $this->withHeaders(msg_headers($w['admin'], $w['estate']))
        ->patchJson("/api/v1/channels/{$w['general']->id}/slow-mode", ['data' => ['seconds' => 15]])
        ->assertOk()
        ->assertJsonPath('data.slow_mode_seconds', 15);
});

it('mutes a channel and clears the mute with off', function () {
    $w = msg_world();

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/mute", ['data' => ['duration' => '8h']])
        ->assertOk()
        ->assertJsonPath('data.muted_until', fn ($v) => $v !== null);

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/mute", ['data' => ['duration' => 'off']])
        ->assertOk()
        ->assertJsonPath('data.muted_until', null);
});
