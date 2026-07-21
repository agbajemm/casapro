<?php

namespace App\Modules\Messaging\Automation\Actions;

use App\Modules\Core\Automation\Actions\ActionContext;
use App\Modules\Messaging\Services\ChannelMembershipService;

/**
 * ActionRegistry handler: membership-follows-occupancy JOIN. Wired to the
 * occupancy.created trigger so a newly activated occupancy joins the estate
 * General channel plus its building channel (A2, checklist 12).
 */
class SyncOccupancyMembershipAction
{
    public function __construct(private ChannelMembershipService $memberships) {}

    public function __invoke(array $params, ActionContext $context): array
    {
        $this->memberships->syncOccupancyActivated($context->estateId, $context->event->payload);

        return ['handled' => 'messaging.sync_membership'];
    }
}
