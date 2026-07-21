<?php

namespace App\Modules\Messaging\Services;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Messaging\Automation\Events\MemberAddedToChannel;
use App\Modules\Messaging\Automation\Events\MemberMadeChannelAdmin;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Notifications\AddedToChannelNotification;
use App\Modules\Messaging\Notifications\MadeChannelAdminNotification;

/**
 * Channel membership lifecycle (A2, A3). Owns the default General channel, the
 * per-building channels, admin add/remove/role ops, and the membership-follows-
 * occupancy sync consumed from B1's OccupancyActivated / OccupancyClosing
 * (registered on the ActionRegistry, see MessagingServiceProvider).
 */
class ChannelMembershipService
{
    public function __construct(
        private AutomationDispatcher $automation,
        private AuditWriter $audit,
        private MessagingNotifier $notifier,
    ) {}

    /** The one default General estate channel; created on demand, idempotent. */
    public function ensureGeneralChannel(int $estateId): Channel
    {
        return Channel::firstOrCreate(
            ['estate_id' => $estateId, 'type' => 'estate'],
            ['name' => 'General', 'status' => 'active', 'settings' => ['official' => true]],
        );
    }

    /** A per-building channel, created on demand, idempotent. */
    public function ensureBuildingChannel(int $estateId, int $buildingId, string $name): Channel
    {
        return Channel::firstOrCreate(
            ['estate_id' => $estateId, 'type' => 'building', 'building_id' => $buildingId],
            ['name' => $name, 'status' => 'active', 'settings' => ['official' => true]],
        );
    }

    /**
     * Add a member (idempotent on the unique (channel_id, user_id)). Fires the
     * automation event and the immediate "added to channel" notification for
     * manual adds; silent for auto (occupancy) joins to avoid onboarding spam.
     */
    public function addMember(Channel $channel, int $userId, string $joinedVia = 'manual', string $role = 'member', bool $notify = true): ChannelMember
    {
        $member = ChannelMember::firstOrCreate(
            ['channel_id' => $channel->id, 'user_id' => $userId],
            ['estate_id' => $channel->estate_id, 'role' => $role, 'joined_via' => $joinedVia],
        );

        if ($member->wasRecentlyCreated) {
            $this->automation->dispatch(new MemberAddedToChannel($channel->estate_id, [
                'channel_id' => $channel->id,
                'user_id' => $userId,
                'joined_via' => $joinedVia,
            ]));

            if ($notify) {
                $this->notifier->deliver($userId, new AddedToChannelNotification(
                    $channel->estate_id, $channel->id, $channel->name,
                ), bypassesMute: true);
            }
        }

        return $member;
    }

    public function removeMember(Channel $channel, int $userId, ?int $actorId = null, bool $audit = true): void
    {
        ChannelMember::where('channel_id', $channel->id)->where('user_id', $userId)->delete();

        if ($audit) {
            $this->audit->write(
                action: 'messaging.member.removed',
                estateId: $channel->estate_id,
                actorId: $actorId,
                subjectType: 'channel',
                subjectId: $channel->id,
                payload: ['user_id' => $userId],
            );
        }
    }

    public function setRole(Channel $channel, int $userId, string $role, ?int $actorId = null): ChannelMember
    {
        $member = ChannelMember::where('channel_id', $channel->id)->where('user_id', $userId)->firstOrFail();
        $wasAdmin = $member->isAdmin();
        $member->update(['role' => $role]);

        $this->audit->write(
            action: 'messaging.member.role_set',
            estateId: $channel->estate_id,
            actorId: $actorId,
            subjectType: 'channel',
            subjectId: $channel->id,
            payload: ['user_id' => $userId, 'role' => $role],
        );

        if ($role === 'channel_admin' && ! $wasAdmin) {
            $this->automation->dispatch(new MemberMadeChannelAdmin($channel->estate_id, [
                'channel_id' => $channel->id,
                'user_id' => $userId,
            ]));
            $this->notifier->deliver($userId, new MadeChannelAdminNotification(
                $channel->estate_id, $channel->id, $channel->name,
            ), bypassesMute: true);
        }

        return $member;
    }

    /**
     * Membership-follows-occupancy JOIN (A2, checklist 12). Joins the estate
     * General channel plus the occupancy's building channel. Shortlet stayers are
     * excluded from resident channels unless community.stayer_channel is on.
     *
     * @param  array<string,mixed>  $payload  occupancy.created snapshot
     */
    public function syncOccupancyActivated(int $estateId, array $payload): void
    {
        $userId = $payload['user_id'] ?? null;
        if (! $userId) {
            return; // invite pending, no account yet
        }

        $role = $payload['role'] ?? null;
        if ($role === 'shortlet_guest' && ! $this->stayerChannelEnabled($estateId)) {
            return;
        }

        // Estate-wide General.
        $general = $this->ensureGeneralChannel($estateId);
        $this->addMember($general, $userId, joinedVia: 'auto', notify: false);

        // Building channel, resolved from the unit.
        $unitId = $payload['unit_id'] ?? null;
        if ($unitId) {
            $occ = UnitOccupancy::find($payload['occupancy_id'] ?? 0);
            $unit = $occ?->unit;
            if ($unit && $unit->building_id) {
                $name = $unit->building?->name ?? 'Building';
                $channel = $this->ensureBuildingChannel($estateId, $unit->building_id, $name);
                $this->addMember($channel, $userId, joinedVia: 'auto', notify: false);
            }
        }
    }

    /**
     * Membership-follows-occupancy REMOVE (A2, checklist 12). The departed member
     * loses access to every channel; server-side history is retained.
     *
     * @param  array<string,mixed>  $payload  occupancy.closing snapshot
     */
    public function syncOccupancyClosing(int $estateId, array $payload): void
    {
        $occ = UnitOccupancy::find($payload['occupancy_id'] ?? 0);
        $userId = $occ?->user_id ?? ($payload['user_id'] ?? null);
        if (! $userId) {
            return;
        }

        // Retain history if the user still holds another active occupancy here.
        $stillActive = UnitOccupancy::where('user_id', $userId)
            ->where('estate_id', $estateId)
            ->where('status', 'active')
            ->exists();
        if ($stillActive) {
            return;
        }

        $channelIds = Channel::where('estate_id', $estateId)->pluck('id');
        ChannelMember::whereIn('channel_id', $channelIds)->where('user_id', $userId)->delete();

        $this->audit->write(
            action: 'messaging.membership.occupancy_closed',
            estateId: $estateId,
            actorKind: 'system',
            subjectType: 'user',
            subjectId: $userId,
            payload: ['occupancy_id' => $payload['occupancy_id'] ?? null],
        );
    }

    private function stayerChannelEnabled(int $estateId): bool
    {
        $estate = \App\Modules\Core\Models\Estate::find($estateId);

        return (bool) data_get($estate?->settings, 'community.stayer_channel', false);
    }
}
