<?php

namespace App\Modules\Community\Http\Requests;

/** Edit an estate handbook page (community.md). Body is sanitized on write. */
class UpdateHandbookRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:50000'],
        ];
    }
}
