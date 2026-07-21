<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Identity\Services\InvitationService;
use App\Modules\Identity\Services\OccupancyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Occupancy lifecycle (identity.md 2.2). Occupancies close, never delete.
 */
class OccupancyController extends ApiController
{
    public function __construct(private OccupancyService $service, private InvitationService $invitations) {}

    public function store(Request $request, Unit $unit): JsonResponse
    {
        $this->authorize('create', UnitOccupancy::class);

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'role' => ['required', 'in:owner,tenant,shortlet_guest,household_member,domestic_staff'],
            'starts_at' => ['nullable', 'date'],
            'rent_amount' => ['nullable', 'integer', 'min:0'],
            'rent_due_day' => ['nullable', 'integer', 'between:1,28'],
            'rent_frequency' => ['nullable', 'in:monthly,quarterly,annual'],
            'invite' => ['nullable', 'array'],
            'invite.email' => ['required_with:invite', 'email'],
            'invite.name' => ['nullable', 'string', 'max:120'],
        ]);

        // Membership without a user: create a pending invitation, occupancy waits.
        $occupancy = $this->service->create($unit, collect($validated)->except('invite')->toArray());

        if ($request->filled('invite')) {
            $this->invitations->create([
                'occupancy_id' => $occupancy->id,
                'unit_id' => $unit->id,
                'email' => $validated['invite']['email'],
                'name' => $validated['invite']['name'] ?? null,
                'role' => $validated['role'],
            ], $request->user());
        }

        return $this->data($this->row($occupancy), status: 201);
    }

    public function indexForUnit(Request $request, Unit $unit): JsonResponse
    {
        $this->authorize('viewAny', UnitOccupancy::class);

        $rows = $unit->occupancies()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')->get()
            ->map(fn ($o) => $this->row($o))->values();

        return $this->data($rows);
    }

    public function indexForUser(Request $request, int $user): JsonResponse
    {
        $this->authorize('viewAny', UnitOccupancy::class);

        $rows = UnitOccupancy::where('user_id', $user)->orderByDesc('id')->get()
            ->map(fn ($o) => $this->row($o))->values();

        return $this->data($rows);
    }

    public function show(Request $request, UnitOccupancy $occupancy): JsonResponse
    {
        $this->authorize('view', $occupancy);

        return $this->data($this->row($occupancy, withClearance: true));
    }

    public function update(Request $request, UnitOccupancy $occupancy): JsonResponse
    {
        $this->authorize('update', $occupancy);

        $occupancy->fill($request->validate([
            'role' => ['sometimes', 'in:owner,tenant,shortlet_guest,household_member,domestic_staff'],
            'rent_amount' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'rent_due_day' => ['sometimes', 'nullable', 'integer', 'between:1,28'],
            'rent_frequency' => ['sometimes', 'nullable', 'in:monthly,quarterly,annual'],
        ]))->save();

        return $this->data($this->row($occupancy));
    }

    public function close(Request $request, UnitOccupancy $occupancy): JsonResponse
    {
        $this->authorize('close', $occupancy);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:60'],
            'effective_at' => ['nullable', 'date'],
            'clearance' => ['nullable', 'array'],
        ]);

        $result = $this->service->close(
            $occupancy,
            $validated['reason'],
            $validated['effective_at'] ?? null,
            $validated['clearance'] ?? [],
        );

        return $this->data($this->row($result, withClearance: true));
    }

    private function row(UnitOccupancy $o, bool $withClearance = false): array
    {
        $data = [
            'id' => $o->id,
            'unit_id' => $o->unit_id,
            'user_id' => $o->user_id,
            'role' => $o->role,
            'status' => $o->status,
            'starts_at' => $o->starts_at?->toIso8601String(),
            'ends_at' => $o->ends_at?->toIso8601String(),
            'rent_amount' => $o->rent_amount,
            'rent_due_day' => $o->rent_due_day,
            'rent_frequency' => $o->rent_frequency,
            'parent_occupancy_id' => $o->parent_occupancy_id,
        ];

        if ($withClearance) {
            $data['clearance'] = $o->clearance;
        }

        return $data;
    }
}
