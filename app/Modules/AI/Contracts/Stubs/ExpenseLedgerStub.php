<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\ExpenseLedger;

/** Stub until B2 expense ledger lands (filed in REQUESTS.md). */
class ExpenseLedgerStub implements ExpenseLedger
{
    public function draftExpense(int $estateId, array $draft): array
    {
        return ['status' => 'draft', 'accepted' => false];
    }
}
