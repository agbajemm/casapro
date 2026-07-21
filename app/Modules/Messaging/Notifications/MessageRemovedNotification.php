<?php

namespace App\Modules\Messaging\Notifications;

/** Your message removed by a moderator: immediate in-app + email (A2). */
class MessageRemovedNotification extends MessagingNotification
{
    public function __construct(
        int $estateId,
        int $channelId,
        int $messageId,
        public readonly string $channelName,
    ) {
        parent::__construct($estateId, $channelId, $messageId);
    }

    public function category(): string
    {
        return 'messaging.removed';
    }

    public function title(): string
    {
        return "A message of yours was removed in {$this->channelName}";
    }

    public function body(): ?string
    {
        return 'A channel admin removed it for a policy reason.';
    }

    public function emailsImmediately(): bool
    {
        return true;
    }
}
