<?php

namespace App\Modules\Messaging\Automation\Actions;

use App\Modules\Core\Automation\Actions\ActionContext;
use App\Modules\Messaging\Services\ChannelMembershipService;

/**
 * ActionRegistry handler: membership-follows-occupancy REMOVE. Wired to the
 * occupancy.closing trigger so a departing member loses access to every channel
 * while server-side history is retained (A2, checklist 12).
 */
class RemoveOccupancyMembershipAction
{
    public function __construct(private ChannelMembershipService $memberships) {}

    public function __invoke(array $params, ActionContext $context): array
    {
        $this->memberships->syncOccupancyClosing($context->estateId, $context->event->payload);

        return ['handled' => 'messaging.remove_membership'];
    }
}
