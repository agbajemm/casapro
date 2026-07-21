<?php

namespace App\Modules\Amenities\Http\Requests;

/** Book the service lift for a move (amenities.md). */
class StoreLiftBookingRequest extends AmenityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'move_type' => ['required', 'string', 'in:move_in,move_out'],
            'unit_id' => ['nullable', 'integer'],
            'lift_ref' => ['nullable', 'string', 'max:60'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }
}
