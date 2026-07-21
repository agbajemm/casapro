<?php

namespace App\Modules\AI\Contracts;

/**
 * Seam over B/Access vehicle registry for Plate Glance. Vision reads a plate;
 * this matches it to a resident/visitor record for the guard. The system never
 * opens a barrier on vision alone; the guard confirms.
 */
interface PlateRegistry
{
    /** @return array{matched:bool, owner_label:?string, unit_label:?string, status:string} */
    public function match(int $estateId, string $plate): array;
}
