<?php

namespace App\Modules\Ops\Http\Requests;

/** Patch an asset (ops.md). All fields optional. */
class UpdateAssetRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:160'],
            'category' => ['sometimes', 'string', 'max:60'],
            'serial' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:160'],
            'warranty_expires_at' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', 'in:active,out_of_service,retired'],
        ];
    }
}
