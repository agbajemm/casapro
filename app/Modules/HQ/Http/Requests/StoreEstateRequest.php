<?php

namespace App\Modules\HQ\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEstateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', 'unique:estates,slug'],
            'type' => ['required', 'in:gated_estate,high_rise,mixed'],
            'branding' => ['nullable', 'array'],
            'branding.accent_hex' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'branding.logo_upload_token' => ['nullable', 'string', 'max:64'],
        ];
    }
}
