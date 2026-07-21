<?php

namespace App\Modules\Push\Channels;

use App\Modules\Push\Messages\PushMessage;
use App\Modules\Push\Services\PushDispatcher;
use Illuminate\Notifications\Notification;

/**
 * The 'push' notification channel (Addendum B B2). It plugs into the existing
 * Laravel notification stack so every notification class gains a toPush()
 * representation next to toDatabase() and toMail(): one stack, three rails, no
 * parallel send system (checklist item 17). A notification opts in by adding
 * 'push' to via() and returning a PushMessage from toPush($notifiable); this
 * channel routes it through the central PushDispatcher (redaction, preferences,
 * quiet hours, queued delivery).
 *
 * Registered as the 'push' driver in PushServiceProvider::boot().
 */
class PushChannel
{
    public function __construct(private readonly PushDispatcher $dispatcher) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toPush')) {
            return;
        }

        $message = $notification->toPush($notifiable);

        if (! $message instanceof PushMessage) {
            return;
        }

        $notificationId = property_exists($notification, 'id') ? $notification->id : null;

        $this->dispatcher->dispatch($notifiable, $message, $notificationId ? (string) $notificationId : null);
    }
}
