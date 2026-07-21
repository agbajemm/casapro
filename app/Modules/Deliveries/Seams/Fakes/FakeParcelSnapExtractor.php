<?php

namespace App\Modules\Deliveries\Seams\Fakes;

use App\Modules\Deliveries\Seams\ParcelSnapExtractor;

/**
 * Deterministic ParcelSnapExtractor for tests and the seeded "extracted" example.
 * Returns a high-confidence vendor/tracking read so the walk-up flow can prove the
 * assistive prefill path without a live vision model.
 */
class FakeParcelSnapExtractor implements ParcelSnapExtractor
{
    public function __construct(
        private string $vendor = 'GIG Logistics',
        private string $tracking = 'GIG-88213',
        private float $confidence = 0.91,
    ) {}

    public function extract(int $estateId, string $imageBinary): array
    {
        return [
            'status' => 'extracted',
            'vendor' => $this->vendor,
            'tracking' => $this->tracking,
            'confidence' => $this->confidence,
        ];
    }
}
