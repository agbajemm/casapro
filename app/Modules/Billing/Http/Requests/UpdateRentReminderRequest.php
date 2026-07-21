<?php

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, unknown fields ignored, money as integer kobo. */
class UpdateRentReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'rent_amount' => ['required', 'integer', 'min:0'],
            'due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'frequency' => ['required', 'in:monthly,quarterly,annual'],
        ];
    }
}
