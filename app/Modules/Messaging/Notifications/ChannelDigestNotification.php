<?php

namespace App\Modules\Messaging\Notifications;

/**
 * New-message chatter delivered as the hourly/daily digest (A2, quiet-by-default
 * SYNTHESIS 2.5). In-app is the immediate unread badge; this is the email rail.
 */
class ChannelDigestNotification extends MessagingNotification
{
    public function __construct(
        int $estateId,
        int $channelId,
        public readonly string $channelName,
        public readonly int $unreadCount,
        public readonly string $cadence = 'hourly',
    ) {
        parent::__construct($estateId, $channelId, null);
    }

    public function category(): string
    {
        return 'messaging.digest';
    }

    public function title(): string
    {
        return "{$this->unreadCount} new messages in {$this->channelName}";
    }

    public function body(): ?string
    {
        return 'Tap to catch up on the conversation.';
    }

    public function emailsImmediately(): bool
    {
        return true;
    }
}
