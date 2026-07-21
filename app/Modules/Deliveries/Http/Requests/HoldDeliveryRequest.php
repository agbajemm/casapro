<?php

namespace App\Modules\Deliveries\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Resident asks the gate to hold at gate for later collection (deliveries.md 2.1).
 */
class HoldDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'preference' => ['nullable', Rule::in(['leave_at_gate', 'call_me', 'hand_to_staff'])],
        ];
    }
}
