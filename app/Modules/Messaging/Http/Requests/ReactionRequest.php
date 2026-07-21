<?php

namespace App\Modules\Messaging\Http\Requests;

use App\Modules\Messaging\Models\MessageReaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Reaction add/remove. Any value outside the fixed v1 set returns 422 (A5). */
class ReactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.emoji' => ['required', 'string', Rule::in(MessageReaction::EMOJI)],
        ];
    }

    public function emoji(): string
    {
        return (string) $this->input('data.emoji');
    }
}
