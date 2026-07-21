<?php

namespace App\Modules\Tours\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UnitAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'available' => ['required', 'boolean'],
            'asking_rent_kobo' => ['nullable', 'integer', 'min:0'],
            'asking_period' => ['nullable', 'string', 'in:annual,monthly'],
        ];
    }
}
