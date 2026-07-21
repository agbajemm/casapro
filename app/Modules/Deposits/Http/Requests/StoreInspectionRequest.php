<?php

namespace App\Modules\Deposits\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'booking_id' => ['nullable', 'integer', 'min:1'],
            'occupancy_id' => ['nullable', 'integer', 'min:1'],
            'unit_id' => ['nullable', 'integer', 'min:1'],
            'kind' => ['required', 'string', 'in:move_in,move_out'],
        ];
    }
}
