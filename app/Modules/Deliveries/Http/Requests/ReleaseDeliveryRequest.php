<?php

namespace App\Modules\Deliveries\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Resident authorizes release (deliveries.md 3.2). resolution is a fixed set; for
 * hand_to_staff the controller re-validates named_occupancy_id as an active
 * registered occupant of the delivery's unit (422 + audit on a non-occupant).
 */
class ReleaseDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'resolution' => ['required', Rule::in(['let_up', 'hold_at_gate', 'hand_to_staff'])],
            'named_occupancy_id' => ['nullable', 'integer', 'required_if:resolution,hand_to_staff'],
        ];
    }
}
