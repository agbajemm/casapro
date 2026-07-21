<?php

namespace App\Modules\Deposits\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RefundDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'method' => ['required', 'string', 'in:transfer,manual'],
            'amount_kobo' => ['nullable', 'integer', 'min:1'],
            'payout_account_id' => ['nullable', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
