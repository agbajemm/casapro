<?php

namespace App\Modules\Messaging\Notifications;

/**
 * Reaction on your message: immediate in-app, one COALESCED email per message per
 * 30-minute window ("Ada and 4 others reacted"), A2.
 */
class ReactionCoalescedNotification extends MessagingNotification
{
    public function __construct(
        int $estateId,
        int $channelId,
        int $messageId,
        public readonly string $channelName,
        public readonly string $leadName,
        public readonly int $otherCount = 0,
    ) {
        parent::__construct($estateId, $channelId, $messageId);
    }

    public function category(): string
    {
        return 'messaging.reaction';
    }

    public function title(): string
    {
        if ($this->otherCount > 0) {
            return "{$this->leadName} and {$this->otherCount} others reacted to your message";
        }

        return "{$this->leadName} reacted to your message";
    }

    public function body(): ?string
    {
        return "In {$this->channelName}.";
    }

    public function emailsImmediately(): bool
    {
        // Email is coalesced by MessagingNotifier, not sent immediately.
        return false;
    }
}
