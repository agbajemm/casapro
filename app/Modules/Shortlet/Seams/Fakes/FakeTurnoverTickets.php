<?php

namespace App\Modules\Shortlet\Seams\Fakes;

use App\Modules\Shortlet\Seams\TurnoverTickets;
use Illuminate\Support\Str;

/** Deterministic-shape fake of the B4 Ops turnover ticket seam (dev + tests). */
class FakeTurnoverTickets implements TurnoverTickets
{
    public function createTurnover(int $estateId, int $unitId, int $bookingId, string $note): array
    {
        return [
            'id' => random_int(100000, 999999),
            'reference' => 'TKT-'.strtoupper(Str::random(6)),
            'status' => 'open',
        ];
    }
}
