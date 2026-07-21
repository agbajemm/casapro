<?php

namespace App\Modules\Messaging\Notifications;

/** Reply to your message: immediate in-app + email (A2). */
class RepliedNotification extends MessagingNotification
{
    public function __construct(
        int $estateId,
        int $channelId,
        int $messageId,
        public readonly string $channelName,
        public readonly string $senderName,
    ) {
        parent::__construct($estateId, $channelId, $messageId);
    }

    public function category(): string
    {
        return 'messaging.reply';
    }

    public function title(): string
    {
        return "{$this->senderName} replied to you in {$this->channelName}";
    }

    public function body(): ?string
    {
        return 'Tap to open the reply.';
    }

    public function emailsImmediately(): bool
    {
        return true;
    }
}
