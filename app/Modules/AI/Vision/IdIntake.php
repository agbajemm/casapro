<?php

namespace App\Modules\AI\Vision;

use App\Models\User;
use App\Modules\AI\Prompts\AbstractPrompt;
use App\Modules\AI\Prompts\Vision\IdIntakePrompt;

/** ID Intake (PLAYBOOK 7A.3). Assistive extraction only; SmileID or a manager check remains the verification authority. Consequential: always human-confirmed in the review queue. */
class IdIntake extends AbstractVisionAutomation
{
    protected function prompt(): AbstractPrompt
    {
        return app(IdIntakePrompt::class);
    }

    protected function type(): string
    {
        return 'id_intake';
    }

    /** @param array{x:int,y:int,width:int,height:int}|null $crop */
    public function extract(int $estateId, string $imageBinary, ?User $creator = null, ?array $crop = null): array
    {
        return $this->analyze($estateId, $imageBinary, $creator, $crop);
    }
}
