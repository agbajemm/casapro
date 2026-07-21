<?php

namespace App\Modules\Wifi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RotateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
        ];
    }
}
