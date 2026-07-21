<?php

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, unknown fields ignored, money as integer kobo. */
class StoreBillingPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'basis' => ['required', 'in:fixed,per_sqm,per_unit_type'],
            'unit_price' => ['required', 'integer', 'min:0'],
            'unit_type' => ['nullable', 'string', 'max:60', 'required_if:basis,per_unit_type'],
            'active' => ['boolean'],
        ];
    }
}
