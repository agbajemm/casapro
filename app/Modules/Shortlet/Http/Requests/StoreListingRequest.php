<?php

namespace App\Modules\Shortlet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FormRequest validation (SECURITY.md 7): strict types, money as integer kobo. */
class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'unit_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:4000'],
            'base_rate_kobo' => ['required', 'integer', 'min:0'],
            'min_nights' => ['nullable', 'integer', 'min:1', 'max:365'],
            'house_rules' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
