<?php

use App\Modules\Messaging\Models\MessageAttachment;

require_once __DIR__.'/MessagingHelpers.php';

it('403s a non-member on channel show, message list, send, react, and attachment url', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'hello channel');

    bindTenant($w['estate']);
    $attachment = MessageAttachment::create([
        'estate_id' => $w['estate']->id,
        'message_id' => $msg->id,
        'path' => 'messaging/'.$w['general']->id.'/x',
        'mime' => 'image/jpeg',
        'bytes' => 1000,
    ]);

    $h = msg_headers($w['outsider'], $w['estate']);

    $this->withHeaders($h)->getJson("/api/v1/channels/{$w['general']->id}")->assertStatus(403);
    $this->withHeaders($h)->getJson("/api/v1/channels/{$w['general']->id}/messages")->assertStatus(403);
    $this->withHeaders($h)->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => ['body' => 'intrusion']])->assertStatus(403);
    $this->withHeaders($h)->postJson("/api/v1/messages/{$msg->id}/reactions", ['data' => ['emoji' => 'fire']])->assertStatus(403);
    $this->withHeaders($h)->getJson("/api/v1/channels/{$w['general']->id}/attachments/{$attachment->id}")->assertStatus(403);
});

it('lets a channel member read the message list', function () {
    $w = msg_world();
    msg_post($w['general'], $w['alice'], 'first');
    msg_post($w['general'], $w['bob'], 'second');

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->getJson("/api/v1/channels/{$w['general']->id}/messages")
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('lists only my channels with unread counts', function () {
    $w = msg_world();
    // A channel the outsider is not in should not appear for alice unless she is a member.
    msg_post($w['general'], $w['bob'], 'unread one');
    msg_post($w['general'], $w['bob'], 'unread two');

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->getJson('/api/v1/channels')
        ->assertOk()
        ->assertJsonPath('data.0.unread', 2)
        ->assertJsonPath('data.0.official', true);
});

it('issues a short-TTL signed attachment url to a member', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'with attachment');
    bindTenant($w['estate']);
    $att = MessageAttachment::create([
        'estate_id' => $w['estate']->id, 'message_id' => $msg->id,
        'path' => 'messaging/'.$w['general']->id.'/y', 'mime' => 'image/png', 'bytes' => 2048,
    ]);

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->getJson("/api/v1/channels/{$w['general']->id}/attachments/{$att->id}")
        ->assertOk()
        ->assertJsonStructure(['data' => ['url', 'expires_in']]);
});
