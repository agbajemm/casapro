<?php

namespace App\Modules\Ops\Http\Requests;

/** Resident rating on a closed ticket (ops.md): 1 to 5 stars plus an optional note. */
class RateTicketRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'stars' => ['required', 'integer', 'min:1', 'max:5'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
