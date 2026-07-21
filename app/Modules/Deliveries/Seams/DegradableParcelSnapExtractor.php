<?php

namespace App\Modules\Deliveries\Seams;

use App\Modules\AI\Services\AiGate;

/**
 * Default degradable ParcelSnapExtractor. It never fatals the walk-up log:
 *  - no ANTHROPIC_API_KEY / budget capped -> ai_disabled (the designed disabled
 *    state; the guard types the fields, checklist 16),
 *  - key present -> defers to a bound B6 vision extractor when one is registered,
 *    else returns manual (assistive-only, never blocks).
 *
 * The concrete B6 vision automation (waybill vendor/tracking read through the
 * ImagePipeline) rebinds this seam at integration; a REQUESTS entry asks B6 to
 * provide it. Until then the manual path carries full function (SECURITY.md 17.6).
 */
class DegradableParcelSnapExtractor implements ParcelSnapExtractor
{
    public function __construct(private AiGate $gate) {}

    public function extract(int $estateId, string $imageBinary): array
    {
        if (! $this->gate->enabled()) {
            return ['status' => 'ai_disabled', 'vendor' => null, 'tracking' => null, 'confidence' => null];
        }

        // Key present but no concrete B6 waybill extractor bound yet: assistive-only,
        // so fall back to manual entry rather than block the guard.
        return ['status' => 'manual', 'vendor' => null, 'tracking' => null, 'confidence' => null];
    }
}
