<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\Announcements;

/** Stub until B4 Announcements lands (filed in REQUESTS.md). */
class AnnouncementsStub implements Announcements
{
    public function recentForEstate(int $estateId, int $limit = 5): array
    {
        return [];
    }
}
