<?php

namespace App\Modules\Deliveries\Http\Requests;

use App\Modules\Access\Support\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Guard logs a walk-up (deliveries.md 3.3). The unit is resolved from the label-only
 * picker; optional parcel_snap_upload_token feeds the assistive vision prefill.
 */
class WalkUpDeliveryRequest extends FormRequest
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
            'courier_name' => ['nullable', 'string', 'max:120'],
            'courier_phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9]{7,15}$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'perishable' => ['nullable', 'boolean'],
            'parcel_snap_upload_token' => ['nullable', 'string', 'max:120'],
        ];
    }
}
