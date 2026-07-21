<?php

namespace App\Modules\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterInviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:10', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
        ];
    }
}
