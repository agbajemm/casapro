<?php

namespace App\Modules\Ops\Http\Requests;

/** Add a comment to a ticket (ops.md): body plus optional upload tokens. */
class StoreCommentRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:4000'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['string', 'max:255'],
        ];
    }
}
