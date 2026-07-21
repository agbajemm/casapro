<?php

namespace App\Modules\Deposits\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deposits\Http\Requests\RefundDepositRequest;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Deposits\Policies\RefundPolicy;
use App\Modules\Deposits\Services\DepositService;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use Illuminate\Http\JsonResponse;

/** Deposit refund (transfer or manual mark). Step-up gated + audited (deposits.md). */
class RefundController extends ApiController
{
    use HandlesModuleAuth;

    public function store(RefundDepositRequest $request, int $id, DepositService $service): JsonResponse
    {
        $deposit = Deposit::find($id);
        if (! $deposit) {
            return $this->error('not_found', 'Deposit not found.', [], 404);
        }
        if (! $this->policyAllows($request, RefundPolicy::class, 'create', $deposit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        // Step-up re-auth required for any deposit refund (SECURITY.md 3), even a
        // manual mark; denied under impersonation.
        if (! $this->steppedUp($request)) {
            return $this->error('forbidden', 'Step-up authentication required.', ['step_up' => 'required'], 403);
        }

        $refund = $service->refund($deposit, $request->validated(), $request->user());

        return $this->data([
            'deposit_id' => $deposit->id,
            'status' => 'refunded',
            'method' => $refund->method,
            'refund_reference' => $refund->refund_reference,
            'amount_kobo' => (int) $refund->amount_kobo,
            'refunded_at' => $refund->refunded_at->toIso8601String(),
        ], ['idempotent_replay' => false]);
    }
}
