<?php

namespace App\Modules\Ops\Http\Requests;

/** Create an asset (ops.md): serial, warranty, location. */
class StoreAssetRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:60'],
            'serial' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:160'],
            'warranty_expires_at' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'in:active,out_of_service,retired'],
        ];
    }
}
