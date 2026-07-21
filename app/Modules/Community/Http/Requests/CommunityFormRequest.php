<?php

namespace App\Modules\Community\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base Community request. The community.md examples wrap mutation bodies in a `data`
 * envelope ({ "data": { ... } }); this flattens that envelope before validation so
 * callers may send either the wrapped or the flat shape (mirrors OpsFormRequest).
 * Policy authorization always runs in the controller, so authorize() stays open.
 */
abstract class CommunityFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = $this->input('data');

        if (is_array($data)) {
            $this->merge($data);
        }
    }
}
