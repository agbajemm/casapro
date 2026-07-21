<?php

namespace App\Modules\Tours\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'slots' => ['required', 'array', 'min:1', 'max:200'],
            'slots.*.date' => ['required', 'date'],
            'slots.*.window' => ['required', 'string', 'max:20'],
            'slots.*.capacity' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
