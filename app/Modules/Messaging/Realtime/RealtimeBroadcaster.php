<?php

namespace App\Modules\Messaging\Realtime;

/**
 * Fires the M14 realtime frames (messaging.md Section 5) when realtime.enabled,
 * otherwise a no-op (clients poll the delta endpoint). Every method is guarded so
 * the feature is invisible until the estate turns Reverb on.
 */
class RealtimeBroadcaster
{
    private function enabled(): bool
    {
        return (bool) config('casapro.features.realtime.enabled', false);
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    public function toChannel(int $estateId, int $channelId, string $event, array $payload): void
    {
        if (! $this->enabled()) {
            return;
        }

        broadcast(new ChannelBroadcastEvent(
            "estate.{$estateId}.channel.{$channelId}",
            $event,
            $payload,
        ));
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    public function toUser(int $estateId, int $userId, string $event, array $payload): void
    {
        if (! $this->enabled()) {
            return;
        }

        broadcast(new ChannelBroadcastEvent(
            "estate.{$estateId}.user.{$userId}",
            $event,
            $payload,
        ));
    }
}
