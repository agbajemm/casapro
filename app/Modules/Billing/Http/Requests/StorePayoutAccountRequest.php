<?php

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, unknown fields ignored, money as integer kobo. */
class StorePayoutAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'scope' => ['required', 'in:estate,unit'],
            'unit_id' => ['nullable', 'integer', 'required_if:scope,unit'],
            'bank_code' => ['required', 'string', 'max:10'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
        ];
    }
}
