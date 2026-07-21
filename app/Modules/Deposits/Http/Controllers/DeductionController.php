<?php

namespace App\Modules\Deposits\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deposits\Http\Requests\StoreDeductionRequest;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Deposits\Models\DepositDeduction;
use App\Modules\Deposits\Policies\DeductionPolicy;
use App\Modules\Deposits\Services\DepositService;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Itemized deductions with evidence (deposits.md). IDEMPOTENT on create. */
class DeductionController extends ApiController
{
    use HandlesModuleAuth;

    public function store(StoreDeductionRequest $request, int $id, DepositService $service): JsonResponse
    {
        $deposit = Deposit::find($id);
        if (! $deposit) {
            return $this->error('not_found', 'Deposit not found.', [], 404);
        }
        if (! $this->policyAllows($request, DeductionPolicy::class, 'create', $deposit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $deduction = $service->addDeduction($deposit, $request->validated(), $request->user());
        $deposit->refresh();

        return $this->data([
            'id' => $deduction->id,
            'deposit_id' => $deposit->id,
            'reason' => $deduction->reason,
            'amount_kobo' => (int) $deduction->amount_kobo,
            'evidence' => array_map(fn ($e) => ['kind' => $e['kind'] ?? 'photo'], $deduction->evidence ?? []),
            'created_by' => $deduction->created_by,
            'created_at' => $deduction->created_at->toIso8601String(),
        ], [
            'deposit' => ['deducted_kobo' => (int) $deposit->deducted_kobo, 'refundable_kobo' => $deposit->refundableKobo()],
        ], 201);
    }

    public function destroy(Request $request, int $id, int $deductionId, DepositService $service): JsonResponse
    {
        $deposit = Deposit::find($id);
        if (! $deposit) {
            return $this->error('not_found', 'Deposit not found.', [], 404);
        }
        if (! $this->policyAllows($request, DeductionPolicy::class, 'delete', $deposit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $deduction = DepositDeduction::where('deposit_id', $deposit->id)->find($deductionId);
        if (! $deduction) {
            return $this->error('not_found', 'Deduction not found.', [], 404);
        }

        $service->deleteDeduction($deposit, $deduction);

        return $this->data(['deleted' => true, 'deducted_kobo' => (int) $deposit->fresh()->deducted_kobo]);
    }
}
