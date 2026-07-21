<?php

namespace App\Modules\Diaspora\Seams\Fakes;

use App\Modules\Diaspora\Seams\UnitTickets;

/** Fake of the B4 Ops ticket read seam (dev + tests): no tickets yet. */
class FakeUnitTickets implements UnitTickets
{
    public function openForUnit(int $estateId, int $unitId): array
    {
        return [];
    }
}
