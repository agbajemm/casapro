<?php

namespace App\Modules\Push\Notifications;

use App\Modules\Push\Messages\PushMessage;
use App\Modules\Push\Templates\PushTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * The canonical worked example of the toPush() convention, exercised by golden
 * journey 16 (guard logs the seeded visitor at the Gate Station, the resident
 * device receives the arrival push). Access notifications belong to the Access
 * module in the long run; this in-module example proves the rail end to end and
 * shows downstream builders the exact shape to copy: via() lists 'push', toPush()
 * returns a redaction-safe PushTemplates factory, and the class is queued.
 */
class GateArrivalNotification extends Notification implements HasPushRepresentation, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $guestName,
        public readonly int $gateLogId,
        public readonly ?int $estateId = null,
    ) {}

    /** @return array<int,string> */
    public function via(object $notifiable): array
    {
        return ['push'];
    }

    public function toPush(object $notifiable): PushMessage
    {
        return PushTemplates::gateArrival($this->guestName, $this->gateLogId, $this->estateId);
    }
}
