<?php

namespace App\Modules\Community\Http\Requests;

/** Moderate a marketplace listing (community.md). approve | hide | remove. */
class ModerateListingRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'in:approve,hide,remove'],
        ];
    }
}
