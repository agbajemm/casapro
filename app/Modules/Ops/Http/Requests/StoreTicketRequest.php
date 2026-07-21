<?php

namespace App\Modules\Ops\Http\Requests;

/** Create a maintenance ticket (ops.md). Photos are prior upload tokens. */
class StoreTicketRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60'],
            'priority' => ['nullable', 'string', 'in:low,normal,high,emergency'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:4000'],
            'unit_id' => ['nullable', 'integer'],
            'person_inside' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['string', 'max:255'],
        ];
    }
}
