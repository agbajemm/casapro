<?php

namespace App\Modules\Ops\Http\Requests;

/** Manually log an incident (ops.md): entry plus optional photos. */
class StoreIncidentRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:4000'],
            'severity' => ['nullable', 'string', 'in:low,medium,high,critical'],
            'occurred_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:160'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['string', 'max:255'],
        ];
    }
}
