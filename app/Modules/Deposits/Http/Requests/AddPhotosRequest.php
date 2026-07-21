<?php

namespace App\Modules\Deposits\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddPhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'room' => ['required', 'string', 'max:60'],
            'upload_tokens' => ['required', 'array', 'min:1'],
            'upload_tokens.*' => ['string', 'max:120'],
            'captured_at' => ['nullable', 'date'],
        ];
    }
}
