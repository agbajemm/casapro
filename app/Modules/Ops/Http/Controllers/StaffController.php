<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Ops\Http\Requests\StoreStaffRequest;
use App\Modules\Ops\Http\Requests\UpdateStaffRequest;
use App\Modules\Ops\Models\Shift;
use App\Modules\Ops\Models\ShiftAttendance;
use App\Modules\Ops\Models\StaffProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Staff profiles (ops.md). Role-gated: a resident listing staff gets 403 (item 5). */
class StaffController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', StaffProfile::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = StaffProfile::query()
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')))
            ->orderBy('name');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (StaffProfile $s) => $this->summary($s),
        );
    }

    public function store(StoreStaffRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', StaffProfile::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $staff = StaffProfile::create($request->validated() + ['active' => $request->boolean('active', true)]);

        return $this->data($this->summary($staff), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $staff = StaffProfile::find($id);

        if (! $staff) {
            return $this->error('not_found', 'Staff profile not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $staff)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->summary($staff) + [
            'roster' => $staff->shifts()->orderByDesc('starts_at')->limit(20)->get()->map(fn (Shift $sh) => [
                'id' => $sh->id,
                'starts_at' => $sh->starts_at?->toIso8601String(),
                'ends_at' => $sh->ends_at?->toIso8601String(),
                'status' => $sh->status,
            ])->all(),
            'attendance' => $staff->attendances()->orderByDesc('recorded_at')->limit(20)->get()->map(fn (ShiftAttendance $a) => [
                'id' => $a->id,
                'direction' => $a->direction,
                'recorded_at' => $a->recorded_at?->toIso8601String(),
                'geofence_ok' => (bool) $a->geofence_ok,
            ])->all(),
        ]);
    }

    public function update(UpdateStaffRequest $request, int $id): JsonResponse
    {
        $staff = StaffProfile::find($id);

        if (! $staff) {
            return $this->error('not_found', 'Staff profile not found.', [], 404);
        }

        if (! $this->allows($request, 'update', $staff)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $staff->fill($request->validated())->save();

        return $this->data($this->summary($staff));
    }

    private function summary(StaffProfile $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'role' => $s->role,
            'phone' => $s->phone,
            'employment_type' => $s->employment_type,
            'active' => (bool) $s->active,
        ];
    }
}
