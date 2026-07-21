<?php

namespace App\Modules\Messaging\Notifications;

/** Made channel admin: immediate in-app + email (A2). */
class MadeChannelAdminNotification extends MessagingNotification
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
        return 'messaging.made_admin';
    }

    public function title(): string
    {
        return "You are now an admin of {$this->channelName}";
    }

    public function body(): ?string
    {
        return 'You can pin, moderate, and use @everyone.';
    }

    public function emailsImmediately(): bool
    {
        return true;
    }
}
