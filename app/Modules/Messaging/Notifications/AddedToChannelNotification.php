<?php

namespace App\Modules\Messaging\Notifications;

/** Added to a channel: immediate in-app + email (A2). */
class AddedToChannelNotification extends MessagingNotification
{
    public function __construct(
        int $estateId,
        int $channelId,
        public readonly string $channelName,
    ) {
        parent::__construct($estateId, $channelId, null);
    }

    public function category(): string
    {
        return 'messaging.added';
    }

    public function title(): string
    {
        return "You were added to {$this->channelName}";
    }

    public function body(): ?string
    {
        return 'Tap to open the channel.';
    }

    public function emailsImmediately(): bool
    {
        return true;
    }
}
