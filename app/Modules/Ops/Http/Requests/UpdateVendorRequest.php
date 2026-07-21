<?php

namespace App\Modules\Ops\Http\Requests;

/** Patch a vendor (ops.md). */
class UpdateVendorRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:160'],
            'category' => ['sometimes', 'string', 'max:60'],
            'contact_name' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:160'],
            'status' => ['sometimes', 'string', 'in:active,suspended'],
        ];
    }
}
