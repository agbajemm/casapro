<?php

namespace App\Modules\Amenities\Http\Requests;

/**
 * Set the booking rules for an amenity (amenities.md): capacity, slot length, quiet
 * hours, fee, deposit and the cancellation notice window. Money is integer kobo.
 */
class UpdateRulesRequest extends AmenityFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        // Accept a nested quiet_hours { from, to } object (contract shape).
        $quiet = $this->input('quiet_hours');
        if (is_array($quiet)) {
            $this->merge([
                'quiet_from' => $quiet['from'] ?? null,
                'quiet_to' => $quiet['to'] ?? null,
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'slot_length_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'quiet_from' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'quiet_to' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'open_from' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'open_to' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'fee_kobo' => ['nullable', 'integer', 'min:0'],
            'deposit_kobo' => ['nullable', 'integer', 'min:0'],
            'cancel_notice_minutes' => ['nullable', 'integer', 'min:0', 'max:20160'],
            'partial_refund_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }
}
