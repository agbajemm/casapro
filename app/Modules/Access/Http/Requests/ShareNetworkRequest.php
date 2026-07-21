<?php

namespace App\Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Network share requires a due-process note (checklist 13). */
class ShareNetworkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'due_process_note' => ['required', 'string', 'min:10', 'max:2000'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['string', 'max:60'],
        ];
    }
}
