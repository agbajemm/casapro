<?php

namespace App\Modules\Shortlet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'listing_id' => ['required', 'integer', 'min:1'],
            'stayer_name' => ['required', 'string', 'max:160'],
            'stayer_email' => ['required', 'email', 'max:200'],
            'stayer_phone' => ['nullable', 'string', 'max:20'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:50'],
            'nightly_rate_kobo' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
