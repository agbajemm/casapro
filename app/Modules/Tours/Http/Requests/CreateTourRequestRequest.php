<?php

namespace App\Modules\Tours\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Public tour request. company_website is the honeypot: it is validated as an
 * optional string but any non-empty value silent-drops in the service before any
 * record is written (tours.md, SECURITY.md 16).
 */
class CreateTourRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:20'],
            'unit_id' => ['nullable', 'integer', 'min:1'],
            'preferred_dates' => ['nullable', 'array', 'max:10'],
            'preferred_dates.*' => ['date'],
            'message' => ['nullable', 'string', 'max:2000'],
            'company_website' => ['nullable', 'string', 'max:200'],
        ];
    }
}
