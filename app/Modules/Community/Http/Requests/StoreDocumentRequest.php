<?php

namespace App\Modules\Community\Http\Requests;

/** Add a vault document (community.md). References an upload_token; unit_id required
 *  when the scope is unit. */
class StoreDocumentRequest extends CommunityFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'upload_token' => ['required', 'string', 'max:255'],
            'scope' => ['required', 'string', 'in:estate,unit'],
            'unit_id' => ['nullable', 'integer', 'required_if:scope,unit'],
            'mime' => ['nullable', 'string', 'max:120'],
            'size_bytes' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
