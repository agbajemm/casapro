<?php

namespace App\Modules\AI\Contracts;

/**
 * Vision consumer seam (PLAYBOOK 7A). B3 Utilities applies Meter Snap drafts
 * behind its own approval gate. B6 produces confidence-scored drafts only.
 */
interface MeterReadings
{
    /** @param array{unit_id?:int, reading:string, confidence:float, image_ref:?string} $draft */
    public function draftReading(int $estateId, array $draft): array;
}
