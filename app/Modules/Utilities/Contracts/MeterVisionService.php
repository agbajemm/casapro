<?php

namespace App\Modules\Utilities\Contracts;

/**
 * The degradable seam the Meter Snap endpoint calls (utilities.md 3, B2.md). B2
 * owns the snap row and review-queue write; B6 owns the actual vision model call
 * and binds the real implementation. When AI is off the default fake reports
 * disabled and the endpoint renders the designed disabled state.
 */
interface MeterVisionService
{
    public function isEnabled(): bool;

    /**
     * Queue a meter photo for the fast vision tier. Returns a coarse status; the
     * confidence-scored reading arrives later via the MeterReadings consumer seam.
     *
     * @return array{status:string}
     */
    public function queueSnap(int $estateId, int $meterId, string $imagePath): array;
}
