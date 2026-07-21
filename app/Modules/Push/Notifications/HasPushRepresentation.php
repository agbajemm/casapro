<?php

namespace App\Modules\Push\Notifications;

use App\Modules\Push\Messages\PushMessage;

/**
 * The toPush() convention downstream builders (B8 and every module with a
 * notification) adopt. Implement this alongside the usual toDatabase()/toMail(),
 * add 'push' to via(), and return a PushMessage built from a PushTemplates factory
 * so the B3 redaction rule is enforced centrally. Example:
 *
 *   public function via(object $notifiable): array
 *   {
 *       return ['database', 'mail', 'push'];
 *   }
 *
 *   public function toPush(object $notifiable): PushMessage
 *   {
 *       return PushTemplates::gateArrival($this->guestName, $this->gateLogId, $this->estateId);
 *   }
 *
 * Notifications should implement ShouldQueue so the whole stack (including this
 * rail) is queued; the push rail additionally queues its own FCM I/O.
 */
interface HasPushRepresentation
{
    public function toPush(object $notifiable): PushMessage;
}
