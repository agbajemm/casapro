<?php

namespace App\Modules\Deposits\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
            'amount_kobo' => ['required', 'integer', 'min:1'],
            'evidence_upload_tokens' => ['required', 'array', 'min:1'],
            'evidence_upload_tokens.*' => ['string', 'max:120'],
            'inspection_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
