<?php

namespace App\Modules\Messaging\Policies;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Policies\Concerns\ChecksChannelMembership;
use App\Support\Tenancy\TenantContext;

class ChannelPolicy
{
    use ChecksChannelMembership;

    /** Any authenticated estate member can list their own channels. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Managers always; residents only when the estate setting allows. */
    public function create(User $user): bool
    {
        if ($user->hasAnyRole(['estate_admin', 'estate_manager'])) {
            return true;
        }

        $estate = app(TenantContext::class)->estate() ?? Estate::find(app(TenantContext::class)->id());

        return (bool) data_get($estate?->settings, 'community.resident_created_groups', false);
    }

    public function view(User $user, Channel $channel): bool
    {
        return $this->isMember($user, $channel);
    }

    public function read(User $user, Channel $channel): bool
    {
        return $this->isMember($user, $channel);
    }

    public function mute(User $user, Channel $channel): bool
    {
        return $this->isMember($user, $channel);
    }

    public function catchUp(User $user, Channel $channel): bool
    {
        return $this->isMember($user, $channel);
    }

    /** Console moderation: slow mode toggle. */
    public function moderate(User $user, Channel $channel): bool
    {
        return $this->isChannelAdmin($user, $channel);
    }
}
