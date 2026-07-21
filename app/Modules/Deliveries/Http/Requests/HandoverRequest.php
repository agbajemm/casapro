<?php

namespace App\Modules\Deliveries\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Badge-verified handover (deliveries.md 3.4). The server runs the M3 badge check on
 * badge_token against receiving_occupancy_id; the outcome (allow/403) is decided in
 * the controller through the BadgeHandoverVerifier seam, never client-asserted.
 */
class HandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receiving_occupancy_id' => ['required', 'integer'],
            'badge_token' => ['required', 'string', 'max:120'],
            'proof_upload_token' => ['nullable', 'string', 'max:120'],
        ];
    }
}
