<?php

namespace App\Modules\Amenities\Http\Requests;

/** Update an amenity (amenities.md). */
class UpdateAmenityRequest extends AmenityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'kind' => ['sometimes', 'string', 'in:pool,gym,tennis,hall,ev,spa,other'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:160'],
            'status' => ['sometimes', 'string', 'in:active,inactive'],
        ];
    }
}
