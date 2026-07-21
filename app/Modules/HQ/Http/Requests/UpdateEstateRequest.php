<?php

namespace App\Modules\HQ\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEstateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:160'],
            'type' => ['sometimes', 'in:gated_estate,high_rise,mixed'],
            'status' => ['sometimes', 'in:onboarding,active,suspended,archived'],
            'branding' => ['sometimes', 'array'],
            'branding.accent_hex' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'settings' => ['sometimes', 'array'],
        ];
    }
}
