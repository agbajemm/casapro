<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\Unit;
use App\Modules\Ops\Events\MusterEnded;
use App\Modules\Ops\Events\MusterStarted;
use App\Modules\Ops\Http\Requests\MusterCheckInRequest;
use App\Modules\Ops\Http\Requests\StartMusterRequest;
use App\Modules\Ops\Models\Muster;
use App\Modules\Ops\Models\MusterCheckIn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Evacuation muster (ops.md, checklist item 6). Start/check-in/end are audited. The
 * live roll counts expected/safe/unaccounted and lists the units not yet safe.
 */
class MusterController extends ApiController
{
    use HandlesModuleAuth;

    public function start(StartMusterRequest $request, AutomationDispatcher $dispatcher, AuditWriter $audit): JsonResponse
    {
        if (! $this->allows($request, 'start', Muster::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $expected = $data['expected_count'] ?? Unit::query()->count();

        $muster = Muster::create([
            'started_by' => $request->user()->id,
            'title' => $data['title'] ?? null,
            'status' => 'active',
            'started_at' => now(),
            'expected_count' => $expected,
        ]);

        $audit->write(
            action: 'muster.started',
            estateId: (int) $muster->estate_id,
            actorId: $request->user()->id,
            subjectType: Muster::class,
            subjectId: $muster->id,
            payload: ['expected' => (int) $expected],
        );

        $dispatcher->dispatch(new MusterStarted((int) $muster->estate_id, [
            'muster_id' => $muster->id,
            'expected' => (int) $expected,
        ]));

        return $this->data($this->roll($muster), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $muster = Muster::find($id);

        if (! $muster) {
            return $this->error('not_found', 'Muster not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $muster)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->roll($muster));
    }

    public function checkIn(Request $request, int $id, MusterCheckInRequest $checkInRequest, AuditWriter $audit): JsonResponse
    {
        $muster = Muster::find($id);

        if (! $muster) {
            return $this->error('not_found', 'Muster not found.', [], 404);
        }

        if (! $this->allows($request, 'checkIn', $muster)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        if ($muster->status !== 'active') {
            return $this->error('conflict', 'This muster is not active.', [], 409);
        }

        $data = $checkInRequest->validated();

        $checkIn = MusterCheckIn::updateOrCreate(
            ['muster_id' => $muster->id, 'unit_id' => $data['unit_id'] ?? null],
            [
                'estate_id' => $muster->estate_id,
                'user_id' => $data['user_id'] ?? null,
                'name' => $data['name'] ?? null,
                'method' => $data['method'] ?? 'manual',
                'safe' => $data['safe'] ?? true,
                'checked_by' => $request->user()->id,
                'checked_at' => now(),
            ],
        );

        $audit->write(
            action: 'muster.check_in',
            estateId: (int) $muster->estate_id,
            actorId: $request->user()->id,
            subjectType: MusterCheckIn::class,
            subjectId: $checkIn->id,
            payload: ['muster_id' => $muster->id, 'unit_id' => $checkIn->unit_id, 'method' => $checkIn->method],
        );

        return $this->data($this->roll($muster->refresh()));
    }

    public function end(Request $request, int $id, AutomationDispatcher $dispatcher, AuditWriter $audit): JsonResponse
    {
        $muster = Muster::find($id);

        if (! $muster) {
            return $this->error('not_found', 'Muster not found.', [], 404);
        }

        if (! $this->allows($request, 'end', $muster)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $muster->forceFill(['status' => 'ended', 'ended_at' => now()])->save();

        $audit->write(
            action: 'muster.ended',
            estateId: (int) $muster->estate_id,
            actorId: $request->user()->id,
            subjectType: Muster::class,
            subjectId: $muster->id,
            payload: [],
        );

        $dispatcher->dispatch(new MusterEnded((int) $muster->estate_id, ['muster_id' => $muster->id]));

        return $this->data($this->roll($muster));
    }

    private function roll(Muster $muster): array
    {
        $safeUnitIds = $muster->checkIns()->where('safe', true)->whereNotNull('unit_id')->pluck('unit_id')->all();
        $safeCount = $muster->checkIns()->where('safe', true)->count();

        $expected = (int) $muster->expected_count;

        // Units not yet marked safe are the unaccounted roll (capped for the UI).
        $unaccountedUnits = Unit::query()
            ->whereNotIn('id', $safeUnitIds ?: [0])
            ->limit(100)
            ->get(['id', 'label']);

        $unaccountedCount = max($expected - $safeCount, 0);

        return [
            'id' => $muster->id,
            'status' => $muster->status,
            'started_at' => $muster->started_at?->toIso8601String(),
            'ended_at' => $muster->ended_at?->toIso8601String(),
            'counts' => [
                'expected' => $expected,
                'safe' => $safeCount,
                'unaccounted' => $unaccountedCount,
            ],
            'unaccounted' => $unaccountedUnits->map(fn (Unit $u) => [
                'unit_id' => $u->id,
                'name' => $u->label,
            ])->all(),
        ];
    }
}
