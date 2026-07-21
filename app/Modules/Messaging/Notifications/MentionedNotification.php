<?php

namespace App\Modules\Messaging\Notifications;

/** You were mentioned, or @everyone fired: immediate in-app + email (A2). */
class MentionedNotification extends MessagingNotification
{
    public function __construct(
        int $estateId,
        int $channelId,
        int $messageId,
        public readonly string $channelName,
        public readonly string $senderName,
        public readonly bool $isEveryone = false,
    ) {
        parent::__construct($estateId, $channelId, $messageId);
    }

    public function category(): string
    {
        return 'messaging.mention';
    }

    public function title(): string
    {
        return $this->isEveryone
            ? "{$this->senderName} notified {$this->channelName}"
            : "{$this->senderName} mentioned you in {$this->channelName}";
    }

    public function body(): ?string
    {
        return 'Tap to open the message.';
    }

    public function emailsImmediately(): bool
    {
        return true;
    }
}
