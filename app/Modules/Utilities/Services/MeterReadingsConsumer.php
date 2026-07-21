<?php

namespace App\Modules\Utilities\Services;

use App\Modules\AI\Contracts\MeterReadings;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\MeterSnap;

/**
 * Implements B6's vision consumer seam (AI\Contracts\MeterReadings). B6's fast
 * vision tier calls this to deposit a confidence-scored draft into B2's review
 * queue. High confidence records the reading and marks the snap auto_applied;
 * lower confidence routes to the manual review queue (SEC-P2-15: an AI-suggested
 * reading is never blindly trusted).
 */
class MeterReadingsConsumer implements MeterReadings
{
    private const AUTO_APPLY_CONFIDENCE = 0.90;

    public function __construct(private ReadingService $readings) {}

    /**
     * @param  array{unit_id?:int, reading:string, confidence:float, image_ref:?string, meter_id?:int, snap_id?:int}  $draft
     * @return array{status:string, accepted:bool}
     */
    public function draftReading(int $estateId, array $draft): array
    {
        $meter = isset($draft['meter_id'])
            ? Meter::withoutEstateScope()->where('estate_id', $estateId)->find($draft['meter_id'])
            : Meter::withoutEstateScope()->where('estate_id', $estateId)->where('unit_id', $draft['unit_id'] ?? 0)->first();

        if (! $meter) {
            return ['status' => 'unmatched', 'accepted' => false];
        }

        $value = (float) $draft['reading'];
        $confidence = (float) $draft['confidence'];

        $snap = isset($draft['snap_id'])
            ? MeterSnap::withoutEstateScope()->find($draft['snap_id'])
            : null;

        if ($confidence >= self::AUTO_APPLY_CONFIDENCE) {
            $reading = $this->readings->record($meter, $value, now(), source: 'snap');

            $snap?->forceFill([
                'status' => 'auto_applied',
                'extracted_value' => $value,
                'confidence' => $confidence,
                'reading_id' => $reading->id,
            ])->save();

            return ['status' => 'auto_applied', 'accepted' => true];
        }

        $snap?->forceFill([
            'status' => 'review',
            'extracted_value' => $value,
            'confidence' => $confidence,
        ])->save();

        return ['status' => 'review', 'accepted' => false];
    }
}
