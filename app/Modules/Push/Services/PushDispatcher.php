<?php

namespace App\Modules\Push\Services;

use App\Models\User;
use App\Modules\Push\Jobs\DeliverPushMessage;
use App\Modules\Push\Messages\PushMessage;
use App\Modules\Push\Models\PushDelivery;
use App\Modules\Push\Models\PushHeldItem;
use App\Modules\Push\Support\PushEnvelope;

/**
 * The one gate every push passes through (checklist items 1, 2, 11, 12). It:
 *
 *   1. asserts the B3 redaction rule centrally (no send path bypasses it);
 *   2. honors the per-category push preference (opt-out suppresses the push);
 *   3. holds non-urgent pushes generated inside quiet hours for the morning
 *      summary, and lets the server-defined urgent set through live;
 *   4. queues the actual FCM I/O as DeliverPushMessage (queue all sends, B9 law).
 *
 * Urgency is server-defined by the template, never user-editable (safety floor):
 * the urgent set (visitor at gate, SOS acknowledgment, security notice, manager
 *
 * @everyone where allowed) bypasses quiet hours; everything else is held.
 */
class PushDispatcher
{
    public function __construct(
        private readonly QuietHours $quietHours,
    ) {}

    public function dispatch(User $user, PushMessage $message, ?string $notificationId = null): void
    {
        if ($notificationId !== null && $message->getNotificationId() === null) {
            $message->notificationId($notificationId);
        }

        // Central redaction enforcement: a leak throws here, before any queue.
        $message->assertRedactionSafe();

        $prefs = PushPreferences::for($user);

        if (! $prefs->pushEnabled($message->category)) {
            return; // user opted this category out of push
        }

        $inQuietHours = $this->quietHours->isWithin($prefs->quietHours());

        if ($inQuietHours && ! $message->isUrgent()) {
            $this->hold($user, $message);

            return;
        }

        // Queue the delivery I/O. Sync connection runs it inline in tests.
        DeliverPushMessage::dispatch($user->id, $message);
    }

    private function hold(User $user, PushMessage $message): void
    {
        $envelope = new PushEnvelope($message);

        PushHeldItem::create([
            'user_id' => $user->id,
            'estate_id' => $message->getEstateId(),
            'category' => $message->category->value,
            'collapse_key' => $message->getCollapseKey(),
            'notification_id' => $message->getNotificationId(),
            'title' => $message->getTitle(),
            'body' => $message->getBody(),
            'route' => $message->getRoute(),
            'payload' => $envelope->toArray(),
            'held_at' => now(),
        ]);

        PushDelivery::create([
            'estate_id' => $message->getEstateId(),
            'user_id' => $user->id,
            'notification_id' => $message->getNotificationId(),
            'category' => $message->category->value,
            'collapse_key' => $message->getCollapseKey(),
            'status' => PushDelivery::STATUS_HELD,
            'title' => $message->getTitle(),
            'body' => $message->getBody(),
            'route' => $message->getRoute(),
            'ttl' => $message->effectiveTtl(),
        ]);

        event('push.quiet_hours_held', ['user_id' => $user->id, 'category' => $message->category->value]);
    }
}
