<?php

namespace App\Modules\Ops\Http\Requests;

/** Create a preventive maintenance schedule (ops.md): asset_id, cadence, next_due_at. */
class StoreMaintenanceScheduleRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer'],
            'cadence' => ['required', 'string', 'in:weekly,monthly,quarterly,biannual,annual'],
            'next_due_at' => ['required', 'date'],
            'status' => ['nullable', 'string', 'in:active,paused'],
        ];
    }
}
