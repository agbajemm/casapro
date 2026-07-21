<?php

namespace App\Modules\AI\Vision;

use App\Models\User;
use App\Modules\AI\Prompts\AbstractPrompt;
use App\Modules\AI\Prompts\Vision\PlateGlancePrompt;

/** Plate Glance (PLAYBOOK 7A.2). Fast-tier plate read; the system never opens a barrier on vision alone, a guard confirms. Consequential: always human-confirmed in the review queue. */
class PlateGlance extends AbstractVisionAutomation
{
    protected function prompt(): AbstractPrompt
    {
        return app(PlateGlancePrompt::class);
    }

    protected function type(): string
    {
        return 'plate_glance';
    }

    /** @param array{x:int,y:int,width:int,height:int}|null $crop */
    public function read(int $estateId, string $imageBinary, ?User $creator = null, ?array $crop = null): array
    {
        return $this->analyze($estateId, $imageBinary, $creator, $crop);
    }
}
