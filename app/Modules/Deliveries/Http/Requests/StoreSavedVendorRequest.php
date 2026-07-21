<?php

namespace App\Modules\Deliveries\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create a recurring saved vendor (deliveries.md 2.1). NO-TENANT owner-only.
 */
class StoreSavedVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:120'],
            'default_preference' => ['nullable', Rule::in(['leave_at_gate', 'call_me', 'hand_to_staff'])],
        ];
    }
}
