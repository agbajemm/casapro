<?php

namespace App\Modules\Amenities\Http\Requests;

/** Book an amenity slot (amenities.md). unit_id is optional; the caller owns it. */
class StoreBookingRequest extends AmenityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date'],
            'party_size' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'unit_id' => ['nullable', 'integer'],
        ];
    }
}
