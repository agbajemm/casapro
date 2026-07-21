<?php

namespace App\Modules\Community\Http\Requests;

/** AI-assist broadcast draft (community.md). Manager supplies intent bullets. */
class AiDraftRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bullets' => ['required', 'array', 'min:1', 'max:20'],
            'bullets.*' => ['string', 'max:280'],
        ];
    }
}
