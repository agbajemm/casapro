<?php

namespace App\Modules\Community\Http\Requests;

/** Create a marketplace listing (community.md). Price is integer kobo; photos are
 *  prior upload tokens; description is sanitized on write. */
class StoreListingRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:20000'],
            'price_kobo' => ['nullable', 'integer', 'min:0'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['string', 'max:255'],
        ];
    }
}
