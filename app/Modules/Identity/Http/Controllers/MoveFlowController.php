<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\MoveFlowCompleted;
use App\Modules\Core\Automation\Events\MoveFlowStarted;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Identity\Models\MoveFlow;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Move-in / move-out checklist flows (identity.md 2.3).
 */
class MoveFlowController extends ApiController
{
    private const STEPS = [
        'move_in' => ['agreement_signed', 'access_media_issued', 'meter_baseline', 'welcome_pack'],
        'move_out' => ['keys_returned', 'meter_final_read', 'deposit_reconciled'],
    ];

    public function __construct(private AutomationDispatcher $automation) {}

    public function store(Request $request, UnitOccupancy $occupancy): JsonResponse
    {
        $this->authorize('create', MoveFlow::class);

        $validated = $request->validate(['type' => ['required', 'in:move_in,move_out']]);

        $steps = array_map(fn ($key) => ['key' => $key, 'state' => 'pending', 'note' => null], self::STEPS[$validated['type']]);

        $flow = MoveFlow::create([
            'occupancy_id' => $occupancy->id,
            'type' => $validated['type'],
            'steps' => $steps,
            'status' => 'in_progress',
        ]);

        $this->automation->dispatch(new MoveFlowStarted($flow->estate_id, [
            'flow_id' => $flow->id,
            'type' => $flow->type,
        ]));

        return $this->data($this->row($flow), status: 201);
    }

    public function show(Request $request, MoveFlow $flow): JsonResponse
    {
        $this->authorize('view', $flow);

        return $this->data($this->row($flow));
    }

    public function advance(Request $request, MoveFlow $flow, string $step): JsonResponse
    {
        $this->authorize('advance', $flow);

        $validated = $request->validate([
            'state' => ['required', 'in:done,failed,pending'],
            'note' => ['nullable', 'string', 'max:255'],
            'photo_upload_token' => ['nullable', 'string', 'max:64'],
        ]);

        $steps = $flow->steps;
        $found = false;
        foreach ($steps as &$s) {
            if ($s['key'] === $step) {
                $s['state'] = $validated['state'];
                $s['note'] = $validated['note'] ?? $s['note'] ?? null;
                $found = true;
            }
        }
        unset($s);

        abort_unless($found, 404, 'Step not found.');
        $flow->steps = $steps;

        if (collect($steps)->every(fn ($s) => $s['state'] === 'done') && $flow->status !== 'completed') {
            $flow->status = 'completed';
            $flow->completed_at = now();
            $flow->save();

            $this->automation->dispatch(new MoveFlowCompleted($flow->estate_id, [
                'flow_id' => $flow->id,
                'type' => $flow->type,
            ]));
        } else {
            $flow->save();
        }

        return $this->data($this->row($flow));
    }

    private function row(MoveFlow $f): array
    {
        return [
            'flow_id' => $f->id,
            'type' => $f->type,
            'status' => $f->status,
            'steps' => $f->steps,
            'progress' => $f->progress(),
        ];
    }
}
