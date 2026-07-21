<?php

namespace App\Modules\Amenities\Http\Requests;

/** Reschedule a reservation to a new slot (amenities.md). */
class RescheduleReservationRequest extends AmenityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date'],
            'party_size' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
