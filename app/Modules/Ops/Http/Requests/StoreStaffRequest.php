<?php

namespace App\Modules\Ops\Http\Requests;

/** Create a staff profile (ops.md). */
class StoreStaffRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'role' => ['required', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:32'],
            'employment_type' => ['nullable', 'string', 'max:40'],
            'user_id' => ['nullable', 'integer'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
