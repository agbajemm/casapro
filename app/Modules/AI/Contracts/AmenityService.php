<?php

namespace App\Modules\AI\Contracts;

use App\Models\User;

/** Seam over B (amenities). Availability read plus a scoped booking mutation. */
interface AmenityService
{
    /**
     * @param  array{amenity?:string, date?:string}  $params
     * @return array<int, array{amenity:string, date:string, slots:array<int,string>}>
     */
    public function availability(User $caller, int $estateId, array $params): array;

    /**
     * @param  array{amenity:string, date:string, slot:string}  $params
     * @return array{id:int, amenity:string, date:string, slot:string, status:string, deep_link:string}
     */
    public function bookForCaller(User $caller, int $estateId, array $params): array;
}
