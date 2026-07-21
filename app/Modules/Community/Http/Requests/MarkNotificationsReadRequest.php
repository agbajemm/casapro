<?php

namespace App\Modules\Community\Http\Requests;

/** Mark notifications read (community.md). Either specific ids or all. */
class MarkNotificationsReadRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['nullable', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'all' => ['nullable', 'boolean'],
        ];
    }
}
