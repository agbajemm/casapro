<?php

namespace App\Modules\AI\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TourMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Session-token check is enforced in the controller.
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'max:2000'],
        ];
    }
}
