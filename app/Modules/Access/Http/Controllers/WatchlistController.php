<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Events\WatchlistNetworkShared;
use App\Modules\Access\Http\Requests\ShareNetworkRequest;
use App\Modules\Access\Http\Requests\StoreWatchlistRequest;
use App\Modules\Access\Models\NetworkFlag;
use App\Modules\Access\Models\WatchlistEntry;
use App\Modules\Access\Policies\NetworkFlagPolicy;
use App\Modules\Access\Policies\WatchlistPolicy;
use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Watchlist and cross-estate network sharing (access.md 2.5). Sharing is step-up
 * gated (RequireStepUp on the route) and requires a due-process note (checklist 13).
 */
class WatchlistController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, WatchlistPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            WatchlistEntry::query()->orderByDesc('id')->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (WatchlistEntry $e) => $this->present($e),
        );
    }

    public function store(StoreWatchlistRequest $request): JsonResponse
    {
        if (! $this->policyAllows($request, WatchlistPolicy::class, 'create')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $entry = WatchlistEntry::create([
            'estate_id' => Access::estateId(),
            'created_by' => $request->user()->id,
            'subject_type' => $data['subject_type'],
            'name' => $data['name'] ?? null,
            'plate_normalized' => isset($data['plate']) ? Access::normalizePlate($data['plate']) : null,
            'phone' => $data['phone'] ?? null,
            'reason' => $data['reason'],
            'due_process_note' => $data['due_process_note'] ?? null,
            'categories' => $data['categories'] ?? [],
        ]);

        return $this->data($this->present($entry), status: 201);
    }

    public function destroy(Request $request, int $entry): JsonResponse
    {
        $model = WatchlistEntry::find($entry);
        if (! $model) {
            return $this->error('not_found', 'Watchlist entry not found.', [], 404);
        }
        if (! $this->policyAllows($request, WatchlistPolicy::class, 'delete')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $model->delete();

        return $this->data(['id' => $entry, 'deleted' => true]);
    }

    /** Step-up gated promotion to the global network_flags table (checklist 13). */
    public function shareNetwork(ShareNetworkRequest $request, int $entry, AuditWriter $audit, AutomationDispatcher $automation): JsonResponse
    {
        $model = WatchlistEntry::find($entry);
        if (! $model) {
            return $this->error('not_found', 'Watchlist entry not found.', [], 404);
        }
        if (! $this->policyAllows($request, NetworkFlagPolicy::class, 'share')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }
        if (! $this->steppedUp($request)) {
            return $this->error('forbidden', 'Step-up authentication required.', ['step_up' => 'required'], 403);
        }

        $data = $request->validated();
        $estateId = Access::estateId();

        $flag = NetworkFlag::create([
            'public_id' => 'nf_'.Str::random(20),
            'shared_by_estate_id' => $estateId,
            'created_by' => $request->user()->id,
            'subject_type' => $model->subject_type,
            'name' => $model->name,
            'plate_normalized' => $model->plate_normalized,
            'phone' => $model->phone,
            'categories' => $data['categories'],
            'due_process_note' => $data['due_process_note'],
        ]);

        $model->network_flag_id = $flag->id;
        $model->save();

        $audit->write(
            action: 'watchlist.network_shared',
            estateId: $estateId,
            actorId: $request->user()->id,
            subjectType: 'network_flag',
            subjectId: $flag->id,
            payload: ['categories' => $flag->categories, 'watchlist_entry_id' => $model->id],
        );

        $automation->dispatch(new WatchlistNetworkShared($estateId, [
            'network_flag_id' => $flag->id, 'estate_id' => $estateId,
        ]));

        return $this->data([
            'network_flag_id' => $flag->public_id,
            'scope' => 'network',
            'categories' => $flag->categories,
            'due_process_note' => $flag->due_process_note,
            'shared_by_estate' => $estateId,
            'created_at' => $flag->created_at?->toIso8601String(),
        ], status: 201);
    }

    private function present(WatchlistEntry $e): array
    {
        return [
            'id' => $e->id,
            'subject_type' => $e->subject_type,
            'name' => $e->name,
            'phone' => $e->phone,
            'reason' => $e->reason,
            'due_process_note' => $e->due_process_note,
            'categories' => $e->categories ?? [],
            'shared_to_network' => $e->network_flag_id !== null,
            'created_at' => $e->created_at?->toIso8601String(),
        ];
    }
}
