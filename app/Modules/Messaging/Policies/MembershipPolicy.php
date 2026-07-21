<?php

namespace App\Modules\Messaging\Policies;

use App\Models\User;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Policies\Concerns\ChecksChannelMembership;

class MembershipPolicy
{
    use ChecksChannelMembership;

    public function add(User $user, Channel $channel): bool
    {
        return $this->isChannelAdmin($user, $channel);
    }

    public function remove(User $user, Channel $channel): bool
    {
        return $this->isChannelAdmin($user, $channel);
    }

    public function setRole(User $user, Channel $channel): bool
    {
        return $this->isChannelAdmin($user, $channel);
    }

    /** Mention autocomplete is co-member scoped (A5, enumeration guard). */
    public function search(User $user, Channel $channel): bool
    {
        return $this->isMember($user, $channel);
    }
}
