<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.role' => ['required', 'in:channel_admin,member'],
        ];
    }

    public function role(): string
    {
        return (string) $this->input('data.role');
    }
}
