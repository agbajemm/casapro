<?php

namespace App\Modules\Deposits\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deposits\Http\Requests\CollectDepositRequest;
use App\Modules\Deposits\Http\Requests\StoreDepositRequest;
use App\Modules\Deposits\Http\Requests\StoreDisputeRequest;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Deposits\Models\DepositDispute;
use App\Modules\Deposits\Policies\DepositPolicy;
use App\Modules\Deposits\Services\DepositService;
use App\Modules\Shortlet\Support\Access;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Deposit ledger, collect, statement, disputes (deposits.md M11). */
class DepositController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Deposit::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Deposit::query()->orderByDesc('id')
            ->when($request->query('occupancy'), fn ($q, $v) => $q->where('occupancy_id', $v))
            ->when($request->query('booking'), fn ($q, $v) => $q->where('booking_id', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v));

        $deposits = $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25)));

        // Non-managers see only deposits they are party to (object-level).
        if (! Access::manages($request->user())) {
            $policy = app(DepositPolicy::class);
            $filtered = collect($deposits->items())->filter(fn (Deposit $d) => $policy->isParty($request->user(), $d));

            return $this->data($filtered->map(fn (Deposit $d) => $this->summary($d))->values());
        }

        return $this->paginated($deposits, fn (Deposit $d) => $this->summary($d));
    }

    public function store(StoreDepositRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', Deposit::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $deposit = Deposit::create([
            'occupancy_id' => $data['occupancy_id'] ?? null,
            'booking_id' => $data['booking_id'] ?? null,
            'status' => 'pending',
            'currency' => $data['currency'] ?? 'NGN',
            'required_kobo' => $data['required_kobo'],
            'created_by' => $request->user()->id,
        ]);

        return $this->data($this->detail($deposit), status: 201);
    }

    public function show(Request $request, int $id, DepositService $service): JsonResponse
    {
        $deposit = Deposit::find($id);
        if (! $deposit) {
            return $this->error('not_found', 'Deposit not found.', [], 404);
        }
        if (! $this->allows($request, 'view', $deposit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($deposit) + ['statement' => $service->statement($deposit)]);
    }

    public function collect(CollectDepositRequest $request, int $id, DepositService $service): JsonResponse
    {
        $deposit = Deposit::find($id);
        if (! $deposit) {
            return $this->error('not_found', 'Deposit not found.', [], 404);
        }
        if (! $this->policyAllows($request, DepositPolicy::class, 'collect', $deposit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $email = $deposit->booking?->stayer_email
            ?? $deposit->occupancy?->user?->email
            ?? ($request->user()->email);

        $result = $service->collect($deposit, $email);

        return $this->data($result, ['idempotent_replay' => false]);
    }

    public function hold(Request $request, int $id, DepositService $service): JsonResponse
    {
        $deposit = Deposit::find($id);
        if (! $deposit) {
            return $this->error('not_found', 'Deposit not found.', [], 404);
        }
        if (! $this->policyAllows($request, DepositPolicy::class, 'hold', $deposit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $service->hold($deposit);

        return $this->data($this->detail($deposit->fresh()));
    }

    public function statement(Request $request, int $id, DepositService $service): JsonResponse
    {
        $deposit = Deposit::find($id);
        if (! $deposit) {
            return $this->error('not_found', 'Deposit not found.', [], 404);
        }
        if (! $this->allows($request, 'view', $deposit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($service->statement($deposit));
    }

    public function disputes(Request $request, int $id): JsonResponse
    {
        $deposit = Deposit::find($id);
        if (! $deposit) {
            return $this->error('not_found', 'Deposit not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Deposits\Policies\DisputePolicy::class, 'view', $deposit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($deposit->disputes()->orderBy('id')->get()->map(fn (DepositDispute $d) => [
            'id' => $d->id, 'side' => $d->side, 'body' => $d->body,
            'author_id' => $d->author_id, 'created_at' => $d->created_at?->toIso8601String(),
        ])->all());
    }

    public function storeDispute(StoreDisputeRequest $request, int $id): JsonResponse
    {
        $deposit = Deposit::find($id);
        if (! $deposit) {
            return $this->error('not_found', 'Deposit not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Deposits\Policies\DisputePolicy::class, 'create', $deposit)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $side = Access::manages($request->user()) ? 'estate' : 'resident';
        $note = DepositDispute::create([
            'deposit_id' => $deposit->id,
            'author_id' => $request->user()->id,
            'side' => $side,
            'body' => $request->validated()['body'],
        ]);

        return $this->data([
            'id' => $note->id, 'side' => $note->side, 'body' => $note->body,
            'created_at' => $note->created_at->toIso8601String(),
        ], status: 201);
    }

    private function summary(Deposit $d): array
    {
        return [
            'id' => $d->id,
            'booking_id' => $d->booking_id,
            'occupancy_id' => $d->occupancy_id,
            'status' => $d->status,
            'required_kobo' => (int) $d->required_kobo,
            'held_kobo' => (int) $d->held_kobo,
            'deducted_kobo' => (int) $d->deducted_kobo,
            'refundable_kobo' => $d->refundableKobo(),
        ];
    }

    private function detail(Deposit $d): array
    {
        return $this->summary($d) + [
            'collected_kobo' => (int) $d->collected_kobo,
            'refunded_kobo' => (int) $d->refunded_kobo,
            'currency' => $d->currency,
            'created_at' => $d->created_at?->toIso8601String(),
        ];
    }
}
