<?php

use App\Modules\Core\Models\Notification;
use App\Modules\Messaging\Jobs\DispatchChannelDigests;
use App\Modules\Messaging\Jobs\SendCoalescedReactionEmail;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Models\MessageReaction;
use Illuminate\Support\Facades\Bus;

require_once __DIR__.'/MessagingHelpers.php';

it('toggles a reaction and enforces the fixed emoji set', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'react to me');

    // Add.
    $this->withHeaders(msg_headers($w['bob'], $w['estate']))
        ->postJson("/api/v1/messages/{$msg->id}/reactions", ['data' => ['emoji' => 'fire']])
        ->assertOk()->assertJsonPath('data.count', 1)->assertJsonPath('data.me', true);

    // Toggle off.
    $this->withHeaders(msg_headers($w['bob'], $w['estate']))
        ->postJson("/api/v1/messages/{$msg->id}/reactions", ['data' => ['emoji' => 'fire']])
        ->assertOk()->assertJsonPath('data.count', 0)->assertJsonPath('data.me', false);

    // Invalid emoji.
    $this->withHeaders(msg_headers($w['bob'], $w['estate']))
        ->postJson("/api/v1/messages/{$msg->id}/reactions", ['data' => ['emoji' => 'rocket']])
        ->assertStatus(422);
});

it('keeps reactions unique per message, user, and emoji', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'x');
    bindTenant($w['estate']);

    MessageReaction::create(['estate_id' => $w['estate']->id, 'message_id' => $msg->id, 'user_id' => $w['bob']->id, 'emoji' => 'heart']);

    expect(fn () => MessageReaction::create(['estate_id' => $w['estate']->id, 'message_id' => $msg->id, 'user_id' => $w['bob']->id, 'emoji' => 'heart']))
        ->toThrow(Exception::class);
});

it('coalesces reaction emails to one job per message per window', function () {
    Bus::fake();
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'popular message');

    // Two different members react inside the window.
    $this->withHeaders(msg_headers($w['bob'], $w['estate']))
        ->postJson("/api/v1/messages/{$msg->id}/reactions", ['data' => ['emoji' => 'fire']])->assertOk();

    $carol = memberOf($w['estate'], 'resident');
    msg_join($w['general'], $carol);
    $this->app['auth']->forgetGuards();
    $this->withHeaders(msg_headers($carol, $w['estate']))
        ->postJson("/api/v1/messages/{$msg->id}/reactions", ['data' => ['emoji' => 'clap']])->assertOk();

    Bus::assertDispatchedTimes(SendCoalescedReactionEmail::class, 1);
});

it('delivers a mention immediately in-app to the mentioned member', function () {
    $w = msg_world();

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => [
            'body' => 'over to you @['.$w['bob']->id.']',
            'mentions' => [['user_id' => $w['bob']->id]],
        ]])->assertCreated();

    expect(Notification::where('user_id', $w['bob']->id)->where('category', 'messaging.mention')->count())->toBe(1);
});

it('sends the hourly chatter digest for unread messages, not immediate email', function () {
    $w = msg_world();

    // bob has unread messages from alice; default notify_level is the hourly digest.
    msg_post($w['general'], $w['alice'], 'chatter one');
    msg_post($w['general'], $w['alice'], 'chatter two');
    ChannelMember::where('channel_id', $w['general']->id)->where('user_id', $w['bob']->id)
        ->update(['last_read_message_id' => 0, 'notify_level' => 'digest_hourly']);

    (new DispatchChannelDigests('hourly'))->handle(app(\App\Modules\Core\Services\NotificationWriter::class), app(\App\Support\Tenancy\TenantContext::class));

    expect(Notification::where('user_id', $w['bob']->id)->where('category', 'messaging.digest')->count())->toBe(1);
});

it('does not digest a muted channel', function () {
    $w = msg_world();
    msg_post($w['general'], $w['alice'], 'noise');
    ChannelMember::where('channel_id', $w['general']->id)->where('user_id', $w['bob']->id)
        ->update(['last_read_message_id' => 0, 'notify_level' => 'digest_hourly', 'muted_until' => now()->addWeek()]);

    (new DispatchChannelDigests('hourly'))->handle(app(\App\Modules\Core\Services\NotificationWriter::class), app(\App\Support\Tenancy\TenantContext::class));

    expect(Notification::where('user_id', $w['bob']->id)->where('category', 'messaging.digest')->count())->toBe(0);
});
