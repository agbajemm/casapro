<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Billing\Models\PayoutAccount;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Payments\Http\Requests\RefundRequest;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\RefundService;
use Illuminate\Http\JsonResponse;

/**
 * Refund a settled payment (billing.md). IDEMPOTENT and step-up gated: the route
 * carries EnsureIdempotency and RequireStepUp, and the policy restricts to
 * management (checklist item 5).
 */
class RefundController extends ApiController
{
    use HandlesModuleAuth;

    public function store(RefundRequest $request, int $id, RefundService $refunds): JsonResponse
    {
        $payment = Payment::find($id);

        if (! $payment) {
            return $this->error('not_found', 'Payment not found.', [], 404);
        }

        if (! $this->allows($request, 'refund', $payment)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $payoutAccount = isset($data['payout_account_id'])
            ? PayoutAccount::find($data['payout_account_id'])
            : null;

        try {
            $refund = $refunds->refund($payment, (int) $data['amount'], $data['reason'] ?? null, $payoutAccount, $request->user());
        } catch (\RuntimeException $e) {
            return $this->error('conflict', 'Refund could not be processed.', ['reason' => $e->getMessage()], 409);
        }

        return $this->data([
            'refund_id' => $refund->id,
            'payment_id' => $payment->id,
            'amount' => (int) $refund->amount,
            'status' => $refund->status,
        ], ['idempotent_replay' => false], 201);
    }
}
