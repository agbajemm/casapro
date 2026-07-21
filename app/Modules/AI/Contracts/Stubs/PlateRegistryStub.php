<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\PlateRegistry;

/** Stub until B/Access vehicle registry lands (filed in REQUESTS.md). */
class PlateRegistryStub implements PlateRegistry
{
    public function match(int $estateId, string $plate): array
    {
        return ['matched' => false, 'owner_label' => null, 'unit_label' => null, 'status' => 'unknown'];
    }
}
