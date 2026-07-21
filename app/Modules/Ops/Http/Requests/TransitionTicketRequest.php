<?php

namespace App\Modules\Ops\Http\Requests;

/** Transition a ticket state (ops.md). The state machine guards legality (409). */
class TransitionTicketRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'to' => ['required', 'string', 'in:open,in_progress,resolved,closed'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
