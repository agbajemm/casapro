<?php

namespace App\Modules\Deliveries\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Update a saved vendor (deliveries.md 2.1). NO-TENANT owner-only.
 */
class UpdateSavedVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['sometimes', 'string', 'max:120'],
            'default_preference' => ['sometimes', Rule::in(['leave_at_gate', 'call_me', 'hand_to_staff'])],
        ];
    }
}
