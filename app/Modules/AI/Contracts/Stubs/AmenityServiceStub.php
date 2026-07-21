<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Models\User;
use App\Modules\AI\Contracts\AmenityService;

/** Stub until amenities land (filed in REQUESTS.md). */
class AmenityServiceStub implements AmenityService
{
    public function availability(User $caller, int $estateId, array $params): array
    {
        return [];
    }

    public function bookForCaller(User $caller, int $estateId, array $params): array
    {
        return [
            'id' => 0,
            'amenity' => $params['amenity'] ?? 'amenity',
            'date' => $params['date'] ?? '',
            'slot' => $params['slot'] ?? '',
            'status' => 'requested',
            'deep_link' => '/amenities',
        ];
    }
}
