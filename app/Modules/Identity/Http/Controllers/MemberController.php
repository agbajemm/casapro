<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Identity\Policies\MemberPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Household members and domestic staff (identity.md 2.5). Object-level ownership:
 * only the primary resident (or admin/manager) manages members under a given
 * occupancy. A member is a child unit_occupancies row with parent_occupancy_id.
 */
class MemberController extends ApiController
{
    public function __construct(private AuditWriter $audit) {}

    public function index(Request $request, UnitOccupancy $occupancy): JsonResponse
    {
        abort_unless(app(MemberPolicy::class)->viewAny($request->user(), $occupancy), 403);

        $members = $occupancy->members()->orderBy('id')->get()->map(fn ($m) => $this->row($m))->values();

        return $this->data($members);
    }

    public function store(Request $request, UnitOccupancy $occupancy): JsonResponse
    {
        abort_unless(app(MemberPolicy::class)->create($request->user(), $occupancy), 403);

        $validated = $request->validate([
            'role' => ['required', 'in:household_member,domestic_staff'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'relationship' => ['nullable', 'string', 'max:60'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $member = UnitOccupancy::create([
            'unit_id' => $occupancy->unit_id,
            'user_id' => $validated['user_id'] ?? null,
            'parent_occupancy_id' => $occupancy->id,
            'role' => $validated['role'],
            'member_name' => $validated['name'],
            'member_phone' => $validated['phone'] ?? null,
            'relationship' => $validated['relationship'] ?? null,
            'status' => 'active',
            'starts_at' => now(),
        ]);

        $this->audit->write(
            action: 'occupancy.member_registered',
            estateId: $member->estate_id,
            actorId: $request->user()->id,
            subjectType: 'unit_occupancy',
            subjectId: $member->id,
            payload: ['parent_occupancy_id' => $occupancy->id, 'role' => $member->role],
        );

        return $this->data($this->row($member), status: 201);
    }

    public function destroy(Request $request, UnitOccupancy $occupancy, UnitOccupancy $member): JsonResponse
    {
        abort_unless(app(MemberPolicy::class)->delete($request->user(), $occupancy), 403);

        abort_unless($member->parent_occupancy_id === $occupancy->id, 404, 'Member not found under this occupancy.');

        // Members close, never delete (history integrity).
        $member->forceFill(['status' => 'closed', 'ends_at' => now()])->save();

        $this->audit->write(
            action: 'occupancy.member_closed',
            estateId: $member->estate_id,
            actorId: $request->user()->id,
            subjectType: 'unit_occupancy',
            subjectId: $member->id,
        );

        return $this->data(['id' => $member->id, 'status' => 'closed']);
    }

    private function row(UnitOccupancy $m): array
    {
        return [
            'id' => $m->id,
            'role' => $m->role,
            'parent_occupancy_id' => $m->parent_occupancy_id,
            'name' => $m->member_name,
            'phone' => $m->member_phone,
            'relationship' => $m->relationship,
            'status' => $m->status,
            'starts_at' => $m->starts_at?->toIso8601String(),
        ];
    }
}
