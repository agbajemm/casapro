<?php

namespace App\Modules\Deliveries\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Guard records custody with a shelf/pigeonhole label (deliveries.md 2.2).
 */
class CustodyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'custody_location' => ['required', 'string', 'max:120'],
        ];
    }
}
