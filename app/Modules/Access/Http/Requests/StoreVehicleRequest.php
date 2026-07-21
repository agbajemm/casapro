<?php

namespace App\Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'plate' => ['required', 'string', 'max:32'],
            'make' => ['nullable', 'string', 'max:60'],
            'model' => ['nullable', 'string', 'max:60'],
            'colour' => ['nullable', 'string', 'max:40'],
            'unit_id' => ['nullable', 'integer'],
            'occupancy_id' => ['nullable', 'integer'],
        ];
    }
}
