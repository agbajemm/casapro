<?php

namespace App\Modules\AI\Contracts;

/**
 * Vision consumer seam (PLAYBOOK 7A). B2 applies Expense Snap drafts into the
 * ledger behind its own approval gate.
 */
interface ExpenseLedger
{
    /** @param array{vendor:string, date:string, amount_kobo:int, line_items:array, confidence:float, image_ref:?string} $draft */
    public function draftExpense(int $estateId, array $draft): array;
}
