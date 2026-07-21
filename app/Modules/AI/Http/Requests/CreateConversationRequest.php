<?php

namespace App\Modules\AI\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy is applied in the controller (surface-aware create gate).
    }

    public function rules(): array
    {
        return [
            'surface' => ['required', 'string', 'in:concierge,manager_copilot,tour'],
        ];
    }

    public function surface(): string
    {
        return (string) $this->input('surface');
    }
}
