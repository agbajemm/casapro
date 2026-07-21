<?php

namespace App\Modules\Amenities\Http\Requests;

/** Cancel a reservation (amenities.md). */
class CancelReservationRequest extends AmenityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
