<?php

namespace App\Modules\Messaging\Policies;

use App\Models\User;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Policies\Concerns\ChecksChannelMembership;

class ReactionPolicy
{
    use ChecksChannelMembership;

    public function add(User $user, Message $message): bool
    {
        $channel = $message->channel;

        return $channel !== null && $this->isMember($user, $channel);
    }

    public function remove(User $user, Message $message): bool
    {
        return $this->add($user, $message);
    }
}
