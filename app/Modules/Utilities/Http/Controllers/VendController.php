<?php

namespace App\Modules\Utilities\Http\Controllers;

use App\Modules\Billing\Support\Access;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Utilities\Http\Requests\VendRequest;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\VendTransaction;
use App\Modules\Utilities\Policies\VendPolicy;
use App\Modules\Utilities\Services\VendService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Prepaid vending (utilities.md). IDEMPOTENT (middleware). Amounts are
 * server-priced and ride the PaymentDriver rails (checklist item 14).
 */
class VendController extends ApiController
{
    use HandlesModuleAuth;

    public function store(VendRequest $request, int $meterId, VendService $service): JsonResponse
    {
        $meter = Meter::find($meterId);

        if (! $meter) {
            return $this->error('not_found', 'Meter not found.', [], 404);
        }

        if (! $this->policyAllows($request, VendPolicy::class, 'create', $meter)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        try {
            $vend = $service->vend($meter, (int) $data['amount'], $data['channel'], $request->user());
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'insufficient_wallet_balance') {
                return $this->error('payment_failed', 'Insufficient wallet balance for this vend.', [], 402);
            }

            return $this->error('conflict', 'Vend could not be completed.', ['reason' => $e->getMessage()], 409);
        }

        return $this->data([
            'vend_id' => $vend->id,
            'meter_id' => $vend->meter_id,
            'amount' => (int) $vend->amount,
            'units' => (float) $vend->units,
            'token' => $vend->token,
            'authorization_url' => $vend->getAttribute('authorization_url'),
            'status' => $vend->status,
        ], ['idempotent_replay' => false], 201);
    }

    public function index(Request $request, int $meterId): JsonResponse
    {
        $meter = Meter::find($meterId);

        if (! $meter) {
            return $this->error('not_found', 'Meter not found.', [], 404);
        }

        if (! $this->policyAllows($request, VendPolicy::class, 'viewAny', $meter)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            VendTransaction::where('meter_id', $meter->id)->orderByDesc('id')
                ->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (VendTransaction $v) => $this->present($v),
        );
    }

    public function own(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewOwn', VendTransaction::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $unitIds = UnitOccupancy::withoutEstateScope()
            ->where('estate_id', Access::estateId())
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->pluck('unit_id')->all() ?: [0];

        $meterIds = Meter::query()->whereIn('unit_id', $unitIds)->pluck('id')->all() ?: [0];

        return $this->paginated(
            VendTransaction::query()->whereIn('meter_id', $meterIds)->orderByDesc('id')
                ->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (VendTransaction $v) => $this->present($v),
        );
    }

    private function present(VendTransaction $v): array
    {
        return [
            'vend_id' => $v->id,
            'meter_id' => $v->meter_id,
            'amount' => (int) $v->amount,
            'units' => (float) $v->units,
            'token' => $v->token,
            'channel' => $v->channel,
            'status' => $v->status,
            'created_at' => $v->created_at?->toIso8601String(),
        ];
    }
}
