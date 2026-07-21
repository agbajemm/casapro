<?php

namespace App\Modules\Messaging\Policies;

use App\Models\User;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Policies\Concerns\ChecksChannelMembership;

class ReportPolicy
{
    use ChecksChannelMembership;

    public function create(User $user, Message $message): bool
    {
        $channel = $message->channel;

        return $channel !== null && $this->isMember($user, $channel);
    }

    /** Console moderation queue: channel admins and estate managers. */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function resolve(User $user, Message $message): bool
    {
        $channel = $message->channel;

        return $channel !== null && $this->isChannelAdmin($user, $channel);
    }
}
