<?php

namespace App\Modules\Shortlet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:4000'],
            'base_rate_kobo' => ['sometimes', 'integer', 'min:0'],
            'min_nights' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'house_rules' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
