<?php

namespace App\Modules\Community\Http\Requests;

/** Compose a broadcast draft (community.md). Body is sanitized on write. */
class StoreBroadcastRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:20000'],
            'segment' => ['nullable', 'array'],
            'segment.building_ids' => ['nullable', 'array', 'max:100'],
            'segment.building_ids.*' => ['integer'],
            'segment.roles' => ['nullable', 'array', 'max:20'],
            'segment.roles.*' => ['string', 'max:40'],
            'segment.arrears' => ['nullable', 'string', 'in:overdue,current'],
        ];
    }
}
