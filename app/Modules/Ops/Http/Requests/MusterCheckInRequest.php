<?php

namespace App\Modules\Ops\Http\Requests;

/** Muster check-in (ops.md): QR or manual mark of a person/unit as safe. */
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
