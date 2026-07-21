<?php

namespace App\Modules\AI\Contracts;

use App\Models\User;

/**
 * Seam over B1/Access code minting. The concierge `create_access_code` tool is a
 * thin wrapper: it mints only for the caller's own occupied unit, exactly as the
 * REST controller would. Never trusts a unit id named by the model.
 */
interface AccessCodeMinting
{
    /**
     * @param  array{unit_id:int, purpose:string, valid_from:string, valid_to:string, visitor_name?:string}  $params
     * @return array{code:string, valid_from:string, valid_to:string, deep_link:string}
     */
    public function mintForCaller(User $caller, int $estateId, array $params): array;
}
