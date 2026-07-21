<?php

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, unknown fields ignored, money as integer kobo. */
class StorePledgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'unit_id' => ['nullable', 'integer'],
        ];
    }
}
