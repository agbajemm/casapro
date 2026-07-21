<?php

namespace App\Modules\Community\Http\Requests;

/** Post an announcement (community.md). Body is sanitized on write. */
class StoreAnnouncementRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:20000'],
            'pinned' => ['nullable', 'boolean'],
        ];
    }
}
