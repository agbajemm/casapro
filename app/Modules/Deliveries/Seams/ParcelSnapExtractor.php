<?php

namespace App\Modules\Deliveries\Seams;

/**
 * Narrow vision seam to B6 for Parcel Snap (deliveries.md 2.5, C4). Assistive-only:
 * it extracts vendor and tracking number from a waybill photo to prefill the walk-up
 * log. Low confidence routes to manual entry and it NEVER blocks the guard or
 * auto-approves entry / advances a state transition (SECURITY.md 17.6). Without an
 * ANTHROPIC_API_KEY it returns the designed disabled state, not an error.
 *
 * Same degradable-adapter pattern as B5/B6 seams: the default binding degrades
 * gracefully; a real B6-backed extractor rebinds at integration (REQUESTS filed).
 */
interface ParcelSnapExtractor
{
    /**
     * @return array{status:string, vendor:?string, tracking:?string, confidence:?float}
     *                                                                                   status: extracted | manual | ai_disabled
     */
    public function extract(int $estateId, string $imageBinary): array;
}
