<?php

namespace App\Modules\Ops\Http\Requests;

/** Log a service event against an asset (ops.md). cost is integer kobo. */
class StoreAssetServiceRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'serviced_at' => ['nullable', 'date'],
            'performed_by' => ['nullable', 'string', 'max:160'],
            'cost' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
