<?php

namespace App\Modules\Utilities\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, money as integer kobo. */
class StoreMeterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer'],
            'type' => ['required', 'in:power,water,diesel,gas'],
            'meter_number' => ['required', 'string', 'max:60'],
            'serial' => ['nullable', 'string', 'max:60'],
            'label' => ['nullable', 'string', 'max:120'],
            'tariff_kobo' => ['nullable', 'integer', 'min:0'],
            'low_balance_kobo' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
