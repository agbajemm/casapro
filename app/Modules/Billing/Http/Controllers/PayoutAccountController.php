<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Events\PayoutAccountCreated;
use App\Modules\Billing\Events\PayoutAccountUpdated;
use App\Modules\Billing\Http\Requests\StorePayoutAccountRequest;
use App\Modules\Billing\Http\Requests\UpdatePayoutAccountRequest;
use App\Modules\Billing\Models\PayoutAccount;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Payout accounts (billing.md, SECURITY.md 5). Create and update are step-up
 * gated (RequireStepUp middleware on the route) and audited; the account number
 * is an encrypted cast and only a masked form is ever returned.
 */
class PayoutAccountController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', PayoutAccount::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            PayoutAccount::query()->orderByDesc('id')->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (PayoutAccount $a) => $this->present($a),
        );
    }

    public function store(StorePayoutAccountRequest $request, AuditWriter $audit, AutomationDispatcher $dispatcher): JsonResponse
    {
        if (! $this->allows($request, 'create', PayoutAccount::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $account = PayoutAccount::create([
            'scope' => $data['scope'],
            'unit_id' => $data['unit_id'] ?? null,
            'bank_code' => $data['bank_code'],
            'account_name' => $data['account_name'],
            'account_number' => $data['account_number'],
            'account_number_last4' => substr($data['account_number'], -4),
            'verified' => true,
            'created_by' => $request->user()->id,
        ]);

        $audit->write('payout_account.created', $account->estate_id, $request->user()->id, subjectType: PayoutAccount::class, subjectId: $account->id, payload: ['scope' => $account->scope, 'last4' => $account->account_number_last4]);
        $dispatcher->dispatch(new PayoutAccountCreated($account->estate_id, ['payout_account_id' => $account->id, 'scope' => $account->scope, 'actor' => $request->user()->id]));

        return $this->data($this->present($account), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $account = PayoutAccount::find($id);

        if (! $account) {
            return $this->error('not_found', 'Payout account not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $account)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->present($account));
    }

    public function update(UpdatePayoutAccountRequest $request, int $id, AuditWriter $audit, AutomationDispatcher $dispatcher): JsonResponse
    {
        $account = PayoutAccount::find($id);

        if (! $account) {
            return $this->error('not_found', 'Payout account not found.', [], 404);
        }

        if (! $this->allows($request, 'update', $account)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        if (isset($data['account_number'])) {
            $account->account_number = $data['account_number'];
            $account->account_number_last4 = substr($data['account_number'], -4);
        }
        foreach (['bank_code', 'account_name'] as $field) {
            if (isset($data[$field])) {
                $account->{$field} = $data[$field];
            }
        }
        $account->save();

        $audit->write('payout_account.updated', $account->estate_id, $request->user()->id, subjectType: PayoutAccount::class, subjectId: $account->id, payload: ['last4' => $account->account_number_last4]);
        $dispatcher->dispatch(new PayoutAccountUpdated($account->estate_id, ['payout_account_id' => $account->id, 'scope' => $account->scope, 'actor' => $request->user()->id]));

        return $this->data($this->present($account));
    }

    private function present(PayoutAccount $a): array
    {
        return [
            'id' => $a->id,
            'scope' => $a->scope,
            'unit_id' => $a->unit_id,
            'bank_code' => $a->bank_code,
            'account_name' => $a->account_name,
            'account_number_mask' => $a->mask(),
            'verified' => (bool) $a->verified,
            'created_at' => $a->created_at?->toIso8601String(),
        ];
    }
}
