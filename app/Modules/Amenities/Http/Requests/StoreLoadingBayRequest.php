<?php

namespace App\Modules\Amenities\Http\Requests;

/** Reserve a loading bay slot (amenities.md). */
class StoreLoadingBayRequest extends AmenityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bay_label' => ['nullable', 'string', 'max:60'],
            'unit_id' => ['nullable', 'integer'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }
}
