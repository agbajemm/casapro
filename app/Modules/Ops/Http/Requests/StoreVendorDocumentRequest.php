<?php

namespace App\Modules\Ops\Http\Requests;

/** Attach a vendor document (ops.md): upload_token, expires_at. */
class StoreVendorDocumentRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['nullable', 'string', 'max:60'],
            'upload_token' => ['required', 'string', 'max:255'],
            'expires_at' => ['required', 'date'],
        ];
    }
}
