<?php

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, unknown fields ignored, money as integer kobo. */
class StoreBillingCycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy authorization runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'billing_plan_id' => ['required', 'integer'],
            'label' => ['required', 'string', 'max:120'],
            'frequency' => ['required', 'in:monthly,quarterly,annual'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'due_on' => ['required', 'date'],
        ];
    }
}
