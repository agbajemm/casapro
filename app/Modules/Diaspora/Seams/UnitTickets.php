<?php

namespace App\Modules\Diaspora\Seams;

/**
 * Narrow read seam over B4 Ops tickets. The owner dashboard mirrors open tickets
 * for a unit (read-only). B4 rebinds the real implementation at integration
 * (docs/qa/REQUESTS.md); the Fake returns an empty set so dev/tests stay green.
 */
interface UnitTickets
{
    /**
     * @return array<int,array{id:int, title:string, priority:string, status:string, photo_count:int, opened_at:?string}>
     */
    public function openForUnit(int $estateId, int $unitId): array;
}
