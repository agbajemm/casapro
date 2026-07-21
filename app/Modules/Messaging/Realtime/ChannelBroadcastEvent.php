<?php

namespace App\Modules\Messaging\Realtime;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Generic M14 realtime frame (messaging.md Section 5). Fires on
 * estate.{id}.channel.{id} (or the personal channel for read.advanced) only when
 * realtime.enabled; the RealtimeBroadcaster guards the flag so tests stay green
 * with no Reverb configured.
 */
class ChannelBroadcastEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<string,mixed>  $payload
     */
    public function __construct(
        public string $channelName,
        public string $eventName,
        public array $payload,
    ) {}

    /**
     * @return array<int,PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel($this->channelName)];
    }

    public function broadcastAs(): string
    {
        return $this->eventName;
    }

    /**
     * @return array<string,mixed>
     */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
