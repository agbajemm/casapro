<?php

namespace App\Modules\Ops\Http\Requests;

/** Patch a staff profile (ops.md). */
class UpdateStaffRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:160'],
            'role' => ['sometimes', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:32'],
            'employment_type' => ['nullable', 'string', 'max:40'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
