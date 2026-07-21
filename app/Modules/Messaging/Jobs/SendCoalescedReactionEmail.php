<?php

namespace App\Modules\Messaging\Jobs;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\NotificationWriter;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Models\MessageReaction;
use App\Modules\Messaging\Notifications\ReactionCoalescedNotification;
use App\Support\Tenancy\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Sends ONE coalesced reaction email per message per recipient per 30-min window
 * (A2). Aggregates every reactor on the message since the window opened into
 * "Ada and N others reacted", deep-linked to the message.
 */
class SendCoalescedReactionEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $estateId,
        public int $channelId,
        public int $messageId,
        public int $ownerId,
    ) {}

    public function handle(NotificationWriter $writer, TenantContext $tenant): void
    {
        // Queued work carries no tenant; bind this estate so the [T] scope holds
        // (tenancy law: no withoutEstateScope outside HQ).
        $estate = Estate::find($this->estateId);
        if (! $estate) {
            return;
        }
        $tenant->set($estate);

        $message = Message::find($this->messageId);
        $channel = Channel::find($this->channelId);
        if (! $message || ! $channel) {
            return;
        }

        $reactorIds = MessageReaction::query()
            ->where('message_id', $this->messageId)
            ->where('user_id', '!=', $this->ownerId)
            ->pluck('user_id')
            ->unique()
            ->values();

        if ($reactorIds->isEmpty()) {
            return;
        }

        $lead = User::find($reactorIds->first());
        $leadName = $lead?->name ?? 'Someone';
        $otherCount = max(0, $reactorIds->count() - 1);

        $notice = new ReactionCoalescedNotification(
            $this->estateId, $this->channelId, $this->messageId, $channel->name, $leadName, $otherCount,
        );

        // Coalesced email only (the in-app notice already fired immediately).
        $writer->push(
            user: $this->ownerId,
            category: $notice->category(),
            title: $notice->title(),
            body: $notice->body(),
            deepLink: $notice->deepLink(),
            estateId: $this->estateId,
            email: true,
        );
    }
}
