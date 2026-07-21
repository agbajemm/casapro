<?php

namespace App\Modules\Amenities\Http\Requests;

/** Create an amenity (amenities.md). */
class StoreAmenityRequest extends AmenityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['nullable', 'string', 'in:pool,gym,tennis,hall,ev,spa,other'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:160'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ];
    }
}
