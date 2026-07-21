<?php

namespace App\Modules\Push\Http\Requests;

use App\Modules\Push\Models\PushDelivery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the optional filters on GET /hq/push/deliveries (push.md Section 2):
 * estate, status, and a from/to date window. Authorization is handled by
 * HqPushPolicy + EnsureHqAdmin on the route, so this request only shapes input.
 */
class PushDeliveryFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estate' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in([
                PushDelivery::STATUS_SENT,
                PushDelivery::STATUS_DELIVERED,
                PushDelivery::STATUS_HELD,
                PushDelivery::STATUS_COALESCED,
                PushDelivery::STATUS_SUMMARY,
                PushDelivery::STATUS_PRUNED,
                PushDelivery::STATUS_FAILED,
                PushDelivery::STATUS_SKIPPED,
            ])],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'cursor' => ['sometimes', 'string'],
        ];
    }
}
