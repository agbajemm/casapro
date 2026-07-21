<?php

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, unknown fields ignored, money as integer kobo. */
class UpdateBillingPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'unit_price' => ['sometimes', 'integer', 'min:0'],
            'unit_type' => ['nullable', 'string', 'max:60'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
