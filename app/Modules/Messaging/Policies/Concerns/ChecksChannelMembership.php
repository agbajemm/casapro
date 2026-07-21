<?php

namespace App\Modules\Messaging\Policies\Concerns;

use App\Models\User;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;

/**
 * Channel membership is the object-level security boundary (A5). Every M14 policy
 * proves it before any read or write, so a non-member 403s everywhere.
 */
trait ChecksChannelMembership
{
    protected function member(User $user, Channel $channel): ?ChannelMember
    {
        return ChannelMember::where('channel_id', $channel->id)
            ->where('user_id', $user->id)
            ->first();
    }

    protected function isMember(User $user, Channel $channel): bool
    {
        return $this->member($user, $channel) !== null;
    }

    protected function isChannelAdmin(User $user, Channel $channel): bool
    {
        $member = $this->member($user, $channel);

        return $member?->isAdmin()
            || $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }
}
