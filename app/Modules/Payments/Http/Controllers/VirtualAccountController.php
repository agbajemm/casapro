<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Identity\Models\Unit;
use App\Modules\Payments\Models\VirtualAccount;
use App\Modules\Payments\Policies\VirtualAccountPolicy;
use App\Modules\Payments\Services\VirtualAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Per-unit dedicated virtual account (billing.md). Provision is IDEMPOTENT
 * (middleware) and management only; the account number is encrypted and returned
 * only masked (checklist items 4, 10).
 */
class VirtualAccountController extends ApiController
{
    use HandlesModuleAuth;

    public function provision(Request $request, int $unitId, VirtualAccountService $service): JsonResponse
    {
        $unit = Unit::find($unitId);

        if (! $unit) {
            return $this->error('not_found', 'Unit not found.', [], 404);
        }

        if (! $this->policyAllows($request, VirtualAccountPolicy::class, 'provision', $unit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $va = $service->provision($unit, $request->user()->id);

        return $this->data($this->present($va), ['idempotent_replay' => false], 201);
    }

    public function show(Request $request, int $unitId): JsonResponse
    {
        $unit = Unit::find($unitId);

        if (! $unit) {
            return $this->error('not_found', 'Unit not found.', [], 404);
        }

        if (! $this->policyAllows($request, VirtualAccountPolicy::class, 'view', $unit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $va = VirtualAccount::where('unit_id', $unitId)->first();

        if (! $va) {
            return $this->error('not_found', 'No virtual account for this unit.', [], 404);
        }

        return $this->data($this->present($va));
    }

    private function present(VirtualAccount $va): array
    {
        return [
            'id' => $va->id,
            'unit_id' => $va->unit_id,
            'bank_name' => $va->bank_name,
            'account_name' => $va->account_name,
            'account_number_mask' => $va->mask(),
            'active' => (bool) $va->active,
        ];
    }
}
