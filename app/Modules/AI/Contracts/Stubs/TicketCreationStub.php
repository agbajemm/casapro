<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Models\User;
use App\Modules\AI\Contracts\TicketCreation;

/** Stub until B4 Tickets lands (filed in REQUESTS.md). */
class TicketCreationStub implements TicketCreation
{
    public function createForCaller(User $caller, int $estateId, array $params): array
    {
        return ['id' => 0, 'reference' => 'TKT-PENDING', 'status' => 'open', 'deep_link' => '/tickets'];
    }
}
