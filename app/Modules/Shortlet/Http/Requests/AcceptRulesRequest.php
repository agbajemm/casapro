<?php

namespace App\Modules\Shortlet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcceptRulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'signature_name' => ['required', 'string', 'max:160'],
            'accepted' => ['required', 'boolean', 'accepted'],
        ];
    }
}
