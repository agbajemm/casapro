<?php

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, unknown fields ignored, money as integer kobo. */
class UpdatePayoutAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bank_code' => ['sometimes', 'string', 'max:10'],
            'account_name' => ['sometimes', 'string', 'max:120'],
            'account_number' => ['sometimes', 'string', 'regex:/^[0-9]{10}$/'],
        ];
    }
}
