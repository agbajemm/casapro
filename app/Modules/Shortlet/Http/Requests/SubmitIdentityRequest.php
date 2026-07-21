<?php

namespace App\Modules\Shortlet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitIdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id_document_upload_token' => ['required', 'string', 'max:120'],
            'selfie_upload_token' => ['required', 'string', 'max:120'],
            'id_type' => ['nullable', 'string', 'max:40'],
            'id_number' => ['nullable', 'string', 'max:60'],
        ];
    }
}
