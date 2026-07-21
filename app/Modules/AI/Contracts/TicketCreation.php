<?php

namespace App\Modules\AI\Contracts;

use App\Models\User;

/** Seam over B4/Tickets. `create_ticket` tool wrapper, scoped to the caller. */
interface TicketCreation
{
    /**
     * @param  array{title:string, description:string, category?:string, unit_id?:int}  $params
     * @return array{id:int, reference:string, status:string, deep_link:string}
     */
    public function createForCaller(User $caller, int $estateId, array $params): array;
}
