<?php

namespace App\Modules\Deliveries\Http\Requests;

use App\Modules\Access\Support\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Expect a delivery (deliveries.md 3.1). unit_id must be a real unit in the caller's
 * estate; drop_preference is a fixed set; hand_to_staff requires a named occupancy
 * that the controller re-validates as an active registered occupant of the unit.
 */
class StoreDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $estateId = Access::estateId();

        return [
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('estate_id', $estateId)],
            'vendor' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'kind' => ['nullable', Rule::in(['expected'])],
            'courier_phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9]{7,15}$/'],
            'expected_window' => ['nullable', 'array'],
            'expected_window.from' => ['nullable', 'date'],
            'expected_window.to' => ['nullable', 'date', 'after_or_equal:expected_window.from'],
            'drop_preference' => ['nullable', Rule::in(['leave_at_gate', 'call_me', 'hand_to_staff'])],
            'perishable' => ['nullable', 'boolean'],
            'saved_vendor_id' => ['nullable', 'integer'],
            'named_occupancy_id' => ['nullable', 'integer', 'required_if:drop_preference,hand_to_staff'],
        ];
    }
}
