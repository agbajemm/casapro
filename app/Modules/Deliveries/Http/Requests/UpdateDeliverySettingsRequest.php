<?php

namespace App\Modules\Deliveries\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Edit estate delivery settings (deliveries.md 3.7).
 */
class UpdateDeliverySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'custody_enabled' => ['sometimes', 'boolean'],
            'food_priority_window_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'auto_release_to_staff' => ['sometimes', 'array'],
            'auto_release_to_staff.enabled' => ['required_with:auto_release_to_staff', 'boolean'],
            'auto_release_to_staff.occupancy_ids' => ['sometimes', 'array'],
            'auto_release_to_staff.occupancy_ids.*' => ['integer'],
            'locker_mode' => ['sometimes', Rule::in(['disabled', 'enabled'])],
        ];
    }
}
