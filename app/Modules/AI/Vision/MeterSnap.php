<?php

namespace App\Modules\AI\Vision;

use App\Models\User;
use App\Modules\AI\Prompts\AbstractPrompt;
use App\Modules\AI\Prompts\Vision\MeterSnapPrompt;

/**
 * Meter Snap (PLAYBOOK 7A.1). Fast-tier OCR of a meter photo. High confidence may
 * auto-create the reading (via the MeterReadings seam, owning module applies);
 * low confidence routes to the review queue with the crop highlighted.
 */
class MeterSnap extends AbstractVisionAutomation
{
    protected function prompt(): AbstractPrompt
    {
        return app(MeterSnapPrompt::class);
    }

    protected function type(): string
    {
        return 'meter_snap';
    }

    protected function canAutoApply(float $confidence): bool
    {
        // A meter reading is low-consequence and easily corrected; auto-apply when sure.
        return $confidence >= 0.9;
    }

    /** @param array{x:int,y:int,width:int,height:int}|null $crop region of interest */
    public function read(int $estateId, string $imageBinary, ?User $creator = null, ?array $crop = null): array
    {
        return $this->analyze($estateId, $imageBinary, $creator, $crop);
    }
}
