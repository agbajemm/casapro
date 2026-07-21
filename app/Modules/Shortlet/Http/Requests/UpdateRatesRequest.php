<?php

namespace App\Modules\Shortlet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'nightly_rate_kobo' => ['required', 'integer', 'min:0'],
            'available' => ['required', 'boolean'],
            'min_nights' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }
}
