<?php

namespace App\Modules\Ops\Http\Requests;

/** Assign a ticket to a staff member or a vendor (ops.md). Exactly one target. */
class AssignTicketRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'staff_id' => ['nullable', 'integer', 'required_without:vendor_id'],
            'vendor_id' => ['nullable', 'integer', 'required_without:staff_id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
