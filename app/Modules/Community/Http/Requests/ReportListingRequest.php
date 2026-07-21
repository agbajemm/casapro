<?php

namespace App\Modules\Community\Http\Requests;

/** Report a marketplace listing (community.md). Feeds the moderation queue. */
class ReportListingRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:280'],
        ];
    }
}
