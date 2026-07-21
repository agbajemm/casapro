<?php

namespace App\Modules\Community\Notifications;

/** A new estate announcement is posted (community.md). Quiet-by-default in-app. */
class AnnouncementPostedNotification extends CommunityNotification
{
    public function __construct(
        int $estateId,
        public readonly int $announcementId,
        public readonly string $announcementTitle,
    ) {
        parent::__construct($estateId);
    }

    public function category(): string
    {
        return 'announcements';
    }

    public function title(): string
    {
        return 'New announcement';
    }

    public function body(): ?string
    {
        return $this->announcementTitle;
    }

    public function deepLink(): string
    {
        return '/community/announcements/'.$this->announcementId;
    }

    protected function collapseKey(): string
    {
        return 'announcement-'.$this->announcementId;
    }
}
