<?php

namespace App\Modules\AI\Contracts;

/** Seam over B4/Announcements. Recent estate announcements (lean DTO). */
interface Announcements
{
    /**
     * @return array<int, array{title:string, published_at:string, summary:string}>
     */
    public function recentForEstate(int $estateId, int $limit = 5): array;
}
