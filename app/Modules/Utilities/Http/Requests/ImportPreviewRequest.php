<?php

namespace App\Modules\Utilities\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, money as integer kobo. */
class ImportPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'upload_token' => ['required', 'string', 'max:120'],
            'type' => ['nullable', 'in:power,water,diesel,gas'],
        ];
    }
}
