<?php

namespace App\Modules\Ops\Http\Requests;

/** Patch a maintenance schedule (ops.md). */
class UpdateMaintenanceScheduleRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'cadence' => ['sometimes', 'string', 'in:weekly,monthly,quarterly,biannual,annual'],
            'next_due_at' => ['sometimes', 'date'],
            'last_done_at' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', 'in:active,paused'],
        ];
    }
}
