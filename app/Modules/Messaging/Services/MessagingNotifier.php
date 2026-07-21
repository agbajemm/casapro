<?php

namespace App\Modules\Messaging\Services;

use App\Modules\Core\Services\NotificationWriter;
use App\Modules\Messaging\Jobs\SendCoalescedReactionEmail;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Notifications\MessagingNotification;
use App\Modules\Messaging\Notifications\ReactionCoalescedNotification;
use Illuminate\Support\Facades\Cache;

/**
 * Wires the A2 notification matrix onto B1's existing stack (in-app + queued
 * mail; push via B9's toPush; realtime badge via Reverb). Quiet-by-default
 * (SYNTHESIS 2.5): mentions/replies/@everyone/added/made-admin/removed are
 * immediate in-app + email; reactions coalesce (one email per message per 30-min
 * window); new-message chatter is an immediate badge but an hourly email digest.
 */
class MessagingNotifier
{
    /** One coalesced reaction email per message, per recipient, per 30 minutes. */
    public const REACTION_WINDOW_MINUTES = 30;

    public function __construct(private NotificationWriter $writer) {}

    /**
     * Immediate rail: writes the in-app row and (per the matrix) an immediate
     * email, unless the recipient has muted the channel and the notice does not
     * carry a manager @everyone override.
     */
    public function deliver(int $recipientId, MessagingNotification $n, bool $bypassesMute = false): void
    {
        if (! $bypassesMute && $this->isMuted($recipientId, $n->channelId)) {
            return;
        }

        $this->writer->push(
            user: $recipientId,
            category: $n->category(),
            title: $n->title(),
            body: $n->body(),
            deepLink: $n->deepLink(),
            estateId: $n->estateId,
            email: $n->emailsImmediately(),
        );
    }

    /**
     * Reaction on your message: immediate in-app, coalesced email. The first
     * reaction inside the window schedules one delayed aggregating email; further
     * reactions inside the window only refresh the in-app notice.
     */
    public function reactionAdded(
        int $ownerId,
        int $estateId,
        int $channelId,
        int $messageId,
        string $channelName,
        string $leadName,
        int $otherCount,
    ): void {
        if ($this->isMuted($ownerId, $channelId)) {
            return;
        }

        $notice = new ReactionCoalescedNotification($estateId, $channelId, $messageId, $channelName, $leadName, $otherCount);

        // In-app is immediate (email:false so the writer does not send it now).
        $this->writer->push(
            user: $ownerId,
            category: $notice->category(),
            title: $notice->title(),
            body: $notice->body(),
            deepLink: $notice->deepLink(),
            estateId: $estateId,
            email: false,
        );

        // Coalesced email: one job per (message, recipient) per window.
        $lockKey = "msg:react-coalesce:{$messageId}:{$ownerId}";
        if (Cache::add($lockKey, 1, now()->addMinutes(self::REACTION_WINDOW_MINUTES))) {
            SendCoalescedReactionEmail::dispatch($estateId, $channelId, $messageId, $ownerId)
                ->delay(now()->addMinutes(self::REACTION_WINDOW_MINUTES));
        }
    }

    private function isMuted(int $userId, int $channelId): bool
    {
        $member = ChannelMember::where('channel_id', $channelId)
            ->where('user_id', $userId)
            ->first();

        return $member?->isMuted() ?? false;
    }
}
