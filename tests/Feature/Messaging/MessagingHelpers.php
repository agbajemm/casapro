<?php

/*
 * Shared helpers for the B8 (Messaging, M14) suite. Guarded by function_exists so
 * multiple test files can require_once safely.
 */

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Models\Message;

if (! function_exists('msg_channel')) {
    function msg_channel(Estate $estate, string $type = 'estate', ?int $buildingId = null, string $name = 'General'): Channel
    {
        bindTenant($estate);

        return Channel::create([
            'estate_id' => $estate->id,
            'type' => $type,
            'name' => $name,
            'building_id' => $buildingId,
            'status' => 'active',
        ]);
    }
}

if (! function_exists('msg_join')) {
    function msg_join(Channel $channel, User $user, string $role = 'member'): ChannelMember
    {
        return ChannelMember::firstOrCreate(
            ['channel_id' => $channel->id, 'user_id' => $user->id],
            ['estate_id' => $channel->estate_id, 'role' => $role, 'joined_via' => 'manual'],
        );
    }
}

if (! function_exists('msg_post')) {
    /** Create a message row directly (bypasses the API), for arrange steps. */
    function msg_post(Channel $channel, User $sender, string $body, ?int $replyTo = null): Message
    {
        return Message::create([
            'estate_id' => $channel->estate_id,
            'channel_id' => $channel->id,
            'sender_user_id' => $sender->id,
            'body' => $body,
            'reply_to_id' => $replyTo,
            'kind' => 'user',
            'created_at' => now(),
        ]);
    }
}

if (! function_exists('msg_headers')) {
    /** @return array<string,string> Bearer + tenant headers for an API call. */
    function msg_headers(User $user, Estate $estate, array $extra = []): array
    {
        return bearer($user) + ['X-Estate-Id' => (string) $estate->id, 'Accept' => 'application/json'] + $extra;
    }
}

if (! function_exists('msg_world')) {
    /**
     * A ready estate with a General channel, two channel members, a channel admin
     * (manager), and an estate-member "outsider" who is NOT a channel member (so
     * object-level channel policy, not the estate boundary, produces the 403).
     *
     * @return array{estate:Estate, general:Channel, admin:User, alice:User, bob:User, outsider:User}
     */
    function msg_world(string $slug = 'msg-estate'): array
    {
        $estate = makeEstate($slug);
        $admin = memberOf($estate, 'estate_manager');
        $alice = memberOf($estate, 'resident');
        $bob = memberOf($estate, 'resident');
        $outsider = memberOf($estate, 'resident');

        $general = msg_channel($estate, 'estate');
        msg_join($general, $admin, 'channel_admin');
        msg_join($general, $alice);
        msg_join($general, $bob);

        return compact('estate', 'general', 'admin', 'alice', 'bob', 'outsider');
    }
}
