<?php

namespace App\Modules\Ops\Http\Requests;

/** Assign a roster slot (ops.md). */
class StoreShiftRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'staff_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:160'],
        ];
    }
}
