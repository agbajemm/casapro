<?php

namespace App\Modules\Messaging\Services;

use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;

/**
 * Validates structured mentions against CURRENT channel co-members (A5,
 * checklist 6). A mention of a non-co-member is dropped, never delivered, and
 * surfaced in meta.dropped_mentions. Mentions are never parsed from free text.
 */
class MentionValidator
{
    /**
     * @param  array<int,int>  $requestedUserIds
     * @return array{valid:array<int,int>, dropped:array<int,int>}
     */
    public function partition(Channel $channel, array $requestedUserIds): array
    {
        $requested = collect($requestedUserIds)->map(fn ($id) => (int) $id)->unique()->values();

        if ($requested->isEmpty()) {
            return ['valid' => [], 'dropped' => []];
        }

        $coMembers = ChannelMember::where('channel_id', $channel->id)
            ->whereIn('user_id', $requested->all())
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $valid = $requested->filter(fn ($id) => in_array($id, $coMembers, true))->values()->all();
        $dropped = $requested->reject(fn ($id) => in_array($id, $coMembers, true))->values()->all();

        return ['valid' => $valid, 'dropped' => $dropped];
    }
}
