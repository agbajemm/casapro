<?php

namespace App\Modules\Shortlet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyStayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'verification_state' => ['required', 'string', 'in:verified,rejected,pending'],
        ];
    }
}
