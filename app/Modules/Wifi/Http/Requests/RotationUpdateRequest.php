<?php

namespace App\Modules\Wifi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RotationUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'interval_days' => ['required', 'integer', 'min:1', 'max:365'],
            'reminder_lead_days' => ['nullable', 'integer', 'min:0', 'max:90'],
        ];
    }
}
