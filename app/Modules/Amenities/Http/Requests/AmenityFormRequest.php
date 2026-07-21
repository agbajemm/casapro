<?php

namespace App\Modules\Amenities\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base Amenities request. The amenities.md examples wrap mutation bodies in a `data`
 * envelope ({ "data": { ... } }); this flattens that envelope before validation so
 * callers may send either the wrapped or the flat shape. Policy authorization always
 * runs in the controller, so authorize() stays open here (SECURITY.md 7).
 */
abstract class AmenityFormRequest extends FormRequest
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
