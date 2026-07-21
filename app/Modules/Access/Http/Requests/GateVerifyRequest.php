<?php

namespace App\Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GateVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'input' => ['required', 'string', 'max:255'],
            'gate' => ['nullable', 'string', 'max:60'],
            'photo_upload_token' => ['nullable', 'string'],
        ];
    }
}
