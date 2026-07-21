<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Models\User;
use App\Modules\AI\Contracts\AccessCodeMinting;

/** Deterministic stub until B1 Access minting lands (filed in REQUESTS.md). */
class AccessCodeMintingStub implements AccessCodeMinting
{
    public function mintForCaller(User $caller, int $estateId, array $params): array
    {
        $code = str_pad((string) (crc32($caller->id.$params['unit_id'].$params['valid_from']) % 1000000), 6, '0', STR_PAD_LEFT);

        return [
            'code' => $code,
            'valid_from' => $params['valid_from'],
            'valid_to' => $params['valid_to'],
            'deep_link' => '/access-codes',
        ];
    }
}
