<?php

namespace App\Modules\Community\Notifications;

/** A broadcast reaches a recipient's in-app inbox (community.md). */
class BroadcastSentNotification extends CommunityNotification
{
    public function __construct(
        int $estateId,
        public readonly int $broadcastId,
        public readonly string $broadcastTitle,
    ) {
        parent::__construct($estateId);
    }

    public function title(): string
    {
        return $this->broadcastTitle;
    }

    public function body(): ?string
    {
        return 'A new estate broadcast is in your inbox.';
    }

    public function deepLink(): string
    {
        return '/community/broadcasts/'.$this->broadcastId;
    }

    protected function collapseKey(): string
    {
        return 'broadcast-'.$this->broadcastId;
    }
}
