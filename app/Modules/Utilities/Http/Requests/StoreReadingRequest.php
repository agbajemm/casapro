<?php

namespace App\Modules\Utilities\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, money as integer kobo. */
class StoreReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'value' => ['required', 'numeric', 'min:0'],
            'read_at' => ['required', 'date'],
            'source' => ['nullable', 'in:manual,resident'],
            'allow_rollover' => ['boolean'],
        ];
    }
}
