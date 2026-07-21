<?php

namespace App\Modules\Utilities\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, money as integer kobo. */
class UpdateAlertThresholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'low_balance_kobo' => ['required', 'integer', 'min:0'],
        ];
    }
}
