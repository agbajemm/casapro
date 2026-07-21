<?php

namespace App\Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, unknown fields ignored. */
class StoreAccessCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy runs in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:single,multi,recurring'],
            'purpose' => ['required', 'in:visitor,move,tour,stayer,delivery'],
            'unit_id' => ['nullable', 'integer'],
            'occupancy_id' => ['nullable', 'integer'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'schedule' => ['nullable', 'array'],
            'schedule.days' => ['nullable', 'array'],
            'schedule.days.*' => ['string', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'schedule.from' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'schedule.to' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'visitor' => ['nullable', 'array'],
            'visitor.name' => ['required_with:visitor', 'string', 'max:120'],
            'visitor.phone' => ['nullable', 'string', 'max:20'],
            'visitor.photo_upload_token' => ['nullable', 'string'],
        ];
    }
}
