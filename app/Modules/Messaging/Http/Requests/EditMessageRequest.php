<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EditMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.body' => ['required', 'string', 'max:4000'],
        ];
    }

    public function body(): string
    {
        return (string) $this->input('data.body');
    }
}
