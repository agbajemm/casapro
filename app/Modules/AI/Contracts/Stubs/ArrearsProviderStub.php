<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\ArrearsProvider;

/** Stub until B2 arrears lands (filed in REQUESTS.md). */
class ArrearsProviderStub implements ArrearsProvider
{
    public function openArrears(int $estateId): array
    {
        return [];
    }
}
