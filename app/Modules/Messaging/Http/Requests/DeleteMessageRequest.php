<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** DELETE /messages/{id}. hard=true (admin) requires a reason, audited. */
class DeleteMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['nullable', 'array'],
            'data.hard' => ['nullable', 'boolean'],
            'data.reason' => ['nullable', 'string', 'max:200', 'required_if:data.hard,true'],
        ];
    }

    public function isHard(): bool
    {
        return (bool) $this->input('data.hard', false);
    }

    public function reason(): ?string
    {
        return $this->input('data.reason');
    }
}
