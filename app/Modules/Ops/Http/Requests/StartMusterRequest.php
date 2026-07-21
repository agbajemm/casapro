<?php

namespace App\Modules\Ops\Http\Requests;

/** Start a muster (ops.md): begin evacuation drill/mode. */
class StartMusterRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:160'],
            'expected_count' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
