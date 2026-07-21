<?php

namespace App\Modules\Messaging\Policies;

use App\Models\User;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Policies\Concerns\ChecksChannelMembership;

class MessagePolicy
{
    use ChecksChannelMembership;

    public function viewAny(User $user, Channel $channel): bool
    {
        return $this->isMember($user, $channel);
    }

    public function create(User $user, Channel $channel): bool
    {
        return $this->isMember($user, $channel);
    }

    /** @everyone is only accepted from a channel admin (A5, checklist 5). */
    public function everyone(User $user, Channel $channel): bool
    {
        return $this->isChannelAdmin($user, $channel);
    }

    /** Author only; the 15-min window is enforced in the service/controller. */
    public function update(User $user, Message $message): bool
    {
        return $message->sender_user_id === $user->id;
    }

    /** Author soft-delete, or a channel admin hard-delete. */
    public function delete(User $user, Message $message): bool
    {
        if ($message->sender_user_id === $user->id) {
            return true;
        }

        $channel = $message->channel;

        return $channel !== null && $this->isChannelAdmin($user, $channel);
    }

    public function pin(User $user, Message $message): bool
    {
        $channel = $message->channel;

        return $channel !== null && $this->isChannelAdmin($user, $channel);
    }
}
