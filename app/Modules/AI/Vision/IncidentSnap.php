<?php

namespace App\Modules\AI\Vision;

use App\Models\User;
use App\Modules\AI\Prompts\AbstractPrompt;
use App\Modules\AI\Prompts\TriagePrompt;

/**
 * Incident Snap (PLAYBOOK 7A.7). Ticket photos feed the triage classifier
 * (category, severity hints) per Section 7.3. Consequential routing (emergency to
 * SOS) stays human-confirmed; the extracted hints land in the review queue.
 */
class IncidentSnap extends AbstractVisionAutomation
{
    protected function prompt(): AbstractPrompt
    {
        return app(TriagePrompt::class);
    }

    protected function type(): string
    {
        return 'incident_snap';
    }

    /** @param array{x:int,y:int,width:int,height:int}|null $crop */
    public function classify(int $estateId, string $imageBinary, ?string $description = null, ?User $creator = null, ?array $crop = null): array
    {
        return $this->analyze($estateId, $imageBinary, $creator, $crop, $description ? 'Reporter note: '.$description : null);
    }
}
