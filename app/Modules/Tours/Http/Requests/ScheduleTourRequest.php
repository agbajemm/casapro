<?php

namespace App\Modules\Tours\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleTourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'slot_id' => ['nullable', 'integer', 'min:1'],
            'visit_date' => ['required', 'date'],
            'visit_window' => ['required', 'string', 'max:20'],
        ];
    }
}
