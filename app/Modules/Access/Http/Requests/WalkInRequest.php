<?php

namespace App\Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WalkInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'unit_id' => ['nullable', 'integer'],
            'reason' => ['nullable', 'string', 'max:120'],
            'photo_upload_token' => ['nullable', 'string'],
        ];
    }
}
