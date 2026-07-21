<?php

namespace App\Modules\Community\Http\Requests;

/** Create a poll / AGM vote (community.md). options[], mode, anonymous, closes_at. */
class StorePollRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:280'],
            'options' => ['required', 'array', 'min:2', 'max:20'],
            'options.*.label' => ['required', 'string', 'max:160'],
            'mode' => ['nullable', 'string', 'in:one_per_unit,one_per_person'],
            'anonymous' => ['nullable', 'boolean'],
            'closes_at' => ['nullable', 'date'],
        ];
    }
}
