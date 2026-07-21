<?php

namespace App\Modules\Ops\Http\Requests;

/** Resolve an SOS alert (ops.md): close with an outcome note. */
class ResolveSosRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'outcome_note' => ['required', 'string', 'max:2000'],
        ];
    }
}
