<?php

namespace App\Modules\Ops\Http\Requests;

/** Muster check-in (ops.md): records a person or unit as accounted for during a muster, by QR scan or manual entry. */
class MusterCheckInRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'name' => ['nullable', 'string', 'max:160'],
            'method' => ['nullable', 'string', 'in:qr,manual'],
            'safe' => ['nullable', 'boolean'],
        ];
    }
}
