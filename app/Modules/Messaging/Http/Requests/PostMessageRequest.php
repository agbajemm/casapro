<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /channels/{id}/messages (messaging.md 3). Data-wrapped envelope. Mentions
 * are structured references (mentions[].user_id), never parsed from free text.
 */
class PostMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.body' => ['nullable', 'string', 'max:4000', 'required_without:data.attachments'],
            'data.reply_to_id' => ['nullable', 'integer'],
            'data.attachments' => ['nullable', 'array', 'max:10'],
            'data.attachments.*' => ['string', 'max:120'],
            'data.mentions' => ['nullable', 'array', 'max:50'],
            'data.mentions.*.user_id' => ['required', 'integer'],
            'data.everyone' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string,mixed> */
    public function payload(): array
    {
        $data = $this->input('data', []);

        return [
            'body' => $data['body'] ?? null,
            'reply_to_id' => isset($data['reply_to_id']) ? (int) $data['reply_to_id'] : null,
            'attachments' => $data['attachments'] ?? [],
            'mentions' => collect($data['mentions'] ?? [])->pluck('user_id')->map(fn ($id) => (int) $id)->all(),
            'everyone' => (bool) ($data['everyone'] ?? false),
            'idempotency_key' => $this->header('Idempotency-Key'),
        ];
    }
}
