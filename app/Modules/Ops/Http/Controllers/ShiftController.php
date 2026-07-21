<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Ops\Http\Requests\StoreShiftRequest;
use App\Modules\Ops\Models\Shift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Shift rosters (ops.md). Operations roles view; facility roles assign. */
class ShiftController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Shift::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Shift::query()
            ->when($request->filled('from'), fn ($q) => $q->where('starts_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('starts_at', '<=', $request->date('to')))
            ->when($request->filled('staff_id'), fn ($q) => $q->where('staff_id', $request->integer('staff_id')))
            ->orderBy('starts_at');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Shift $s) => $this->present($s),
        );
    }

    public function store(StoreShiftRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', Shift::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $shift = Shift::create($request->validated() + [
            'qr_token' => 'shiftqr_'.Str::random(24),
            'status' => 'scheduled',
        ]);

        return $this->data($this->present($shift, withQr: true), status: 201);
    }

    private function present(Shift $s, bool $withQr = false): array
    {
        $out = [
            'id' => $s->id,
            'staff_id' => $s->staff_id,
            'starts_at' => $s->starts_at?->toIso8601String(),
            'ends_at' => $s->ends_at?->toIso8601String(),
            'location' => $s->location,
            'status' => $s->status,
        ];

        // The QR token is a clock-in credential: returned only to the roster
        // creator at assign time, never in list reads.
        if ($withQr) {
            $out['qr_token'] = $s->qr_token;
        }

        return $out;
    }
}
