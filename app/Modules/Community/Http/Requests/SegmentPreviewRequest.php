<?php

namespace App\Modules\Community\Http\Requests;

/** Preview a broadcast segment (community.md). Count computed server-side only. */
class SegmentPreviewRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'segment' => ['present', 'array'],
            'segment.building_ids' => ['nullable', 'array', 'max:100'],
            'segment.building_ids.*' => ['integer'],
            'segment.roles' => ['nullable', 'array', 'max:20'],
            'segment.roles.*' => ['string', 'max:40'],
            'segment.arrears' => ['nullable', 'string', 'in:overdue,current'],
        ];
    }
}
