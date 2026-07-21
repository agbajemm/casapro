<?php

namespace App\Modules\Wifi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** password is write-only, stored via encrypted cast (never echoed). */
class StoreCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'max:128'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'occupancy_id' => ['nullable', 'integer'],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}
