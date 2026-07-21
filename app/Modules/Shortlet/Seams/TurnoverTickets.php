<?php

namespace App\Modules\Shortlet\Seams;

/**
 * Narrow seam over B4 Ops (turnover cleaning ticket). Checkout auto-creates a
 * cleaner turnover ticket through this interface; B4 rebinds the real
 * implementation at integration. The Fake serves dev and tests.
 */
interface TurnoverTickets
{
    /**
     * Create a turnover cleaning ticket for a unit after checkout.
     *
     * @return array{id:int, reference:string, status:string}
     */
    public function createTurnover(int $estateId, int $unitId, int $bookingId, string $note): array;
}
