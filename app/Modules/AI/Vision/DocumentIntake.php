<?php

namespace App\Modules\AI\Vision;

use App\Models\User;
use App\Modules\AI\Prompts\AbstractPrompt;
use App\Modules\AI\Prompts\Vision\DocumentIntakePrompt;

/** Document Intake (PLAYBOOK 7A.6). Extracts tenancy agreement terms into a prefilled draft, approval-gated. Consequential: always human-confirmed in the review queue. */
class DocumentIntake extends AbstractVisionAutomation
{
    protected function prompt(): AbstractPrompt
    {
        return app(DocumentIntakePrompt::class);
    }

    protected function type(): string
    {
        return 'document_intake';
    }

    /** @param array{x:int,y:int,width:int,height:int}|null $crop */
    public function extract(int $estateId, string $imageBinary, ?User $creator = null, ?array $crop = null): array
    {
        return $this->analyze($estateId, $imageBinary, $creator, $crop);
    }
}
