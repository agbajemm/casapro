<?php

namespace App\Modules\AI\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy (message) is applied in the controller.
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'max:4000'],
        ];
    }

    public function content(): string
    {
        return (string) $this->input('content');
    }
}
