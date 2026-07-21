<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Models\Wallet;
use App\Modules\Billing\Models\WalletEntry;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends ApiController
{
    use HandlesModuleAuth;

    public function show(Request $request, int $unitId): JsonResponse
    {
        $wallet = Wallet::where('unit_id', $unitId)->first();

        if (! $wallet) {
            return $this->error('not_found', 'Wallet not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $wallet)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data([
            'unit_id' => $wallet->unit_id,
            'balance' => (int) $wallet->balance,
            'hold' => (int) $wallet->hold,
            'available' => (int) $wallet->balance - (int) $wallet->hold,
        ]);
    }

    public function entries(Request $request, int $unitId): JsonResponse
    {
        $wallet = Wallet::where('unit_id', $unitId)->first();

        if (! $wallet) {
            return $this->error('not_found', 'Wallet not found.', [], 404);
        }

        if (! $this->allows($request, 'viewEntries', $wallet)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            WalletEntry::where('wallet_id', $wallet->id)->orderByDesc('id')
                ->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (WalletEntry $e) => [
                'id' => $e->id,
                'entry_type' => $e->entry_type,
                'amount' => (int) $e->amount,
                'reference' => $e->reference,
                'balance_after' => (int) $e->balance_after,
                'posted_at' => $e->posted_at?->toIso8601String(),
            ],
        );
    }
}
