<?php

namespace App\Modules\Messaging\Http\Resources;

use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Models\Message;

/**
 * Channel wire shape (messaging.md 3). `official:true` marks estate/building
 * channels (gold marker, SYNTHESIS 2.4). `unread` is derived from the caller's
 * last_read pointer.
 */
class ChannelResource
{
    /** @return array<string,mixed> */
    public static function make(Channel $channel, ?ChannelMember $member): array
    {
        $lastMessage = Message::where('channel_id', $channel->id)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first();

        return [
            'id' => $channel->id,
            'type' => $channel->type,
            'name' => $channel->name,
            'official' => $channel->isOfficial(),
            'unread' => self::unread($channel, $member),
            'last_message_at' => $lastMessage?->created_at?->toIso8601String(),
            'muted_until' => $member?->muted_until?->toIso8601String(),
        ];
    }

    /** @return array<string,mixed> */
    public static function detail(Channel $channel, ?ChannelMember $member): array
    {
        return array_merge(self::make($channel, $member), [
            'slow_mode_seconds' => $channel->slow_mode_seconds,
            'building_id' => $channel->building_id,
            'my_membership' => $member ? [
                'role' => $member->role,
                'notify_level' => $member->notify_level ?? 'digest_hourly',
                'muted_until' => $member->muted_until?->toIso8601String(),
                'last_read_message_id' => $member->last_read_message_id,
            ] : null,
            'settings' => [
                'official' => $channel->isOfficial(),
            ],
        ]);
    }

    private static function unread(Channel $channel, ?ChannelMember $member): int
    {
        if (! $member) {
            return 0;
        }

        return Message::where('channel_id', $channel->id)
            ->whereNull('deleted_at')
            ->where('id', '>', (int) $member->last_read_message_id)
            ->where('sender_user_id', '!=', $member->user_id)
            ->count();
    }
}
