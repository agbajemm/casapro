<?php

namespace App\Modules\Amenities\Http\Requests;

/** QR check-in at the amenity (amenities.md). */
class CheckInRequest extends AmenityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'qr_token' => ['required', 'string', 'max:120'],
            'amenity_id' => ['nullable', 'integer'],
        ];
    }
}
