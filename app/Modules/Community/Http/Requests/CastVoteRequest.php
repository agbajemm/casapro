<?php

namespace App\Modules\Community\Http\Requests;

/** Cast a ballot (community.md). A single option_id. */
class CastVoteRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'option_id' => ['required', 'integer'],
        ];
    }
}
