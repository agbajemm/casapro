<?php

namespace App\Modules\AI\Vision;

use App\Models\User;
use App\Modules\AI\Prompts\AbstractPrompt;
use App\Modules\AI\Prompts\Vision\ExpenseSnapPrompt;

/** Expense Snap (PLAYBOOK 7A.5). Extracts a vendor invoice into a draft expense, approval-gated into the ledger. Consequential: always human-confirmed in the review queue. */
class ExpenseSnap extends AbstractVisionAutomation
{
    protected function prompt(): AbstractPrompt
    {
        return app(ExpenseSnapPrompt::class);
    }

    protected function type(): string
    {
        return 'expense_snap';
    }

    /** @param array{x:int,y:int,width:int,height:int}|null $crop */
    public function extract(int $estateId, string $imageBinary, ?User $creator = null, ?array $crop = null): array
    {
        return $this->analyze($estateId, $imageBinary, $creator, $crop);
    }
}
