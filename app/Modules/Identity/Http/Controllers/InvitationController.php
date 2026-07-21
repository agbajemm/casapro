<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Invitation;
use App\Modules\Identity\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Resident invitations (identity.md 2.4). The raw token is returned only in the
 * create/resend link and never re-exposed on later GETs.
 */
class InvitationController extends ApiController
{
    public function __construct(private InvitationService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Invitation::class);

        $rows = Invitation::when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')->get()
            ->map(fn (Invitation $i) => $this->row($i))->values();

        return $this->data($rows);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Invitation::class);

        $validated = $request->validate([
            'occupancy_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'email' => ['required', 'email'],
            'name' => ['nullable', 'string', 'max:120'],
            'role' => ['required', 'in:owner,tenant,household_member,domestic_staff'],
        ]);

        $result = $this->service->create($validated, $request->user());
        $invitation = $result['invitation'];
        $estate = $invitation->estate ?? Estate::find($invitation->estate_id);

        return $this->data($this->row($invitation) + [
            'link' => 'https://'.($estate?->slug ?? 'estate').'.casaproos.com/join?token='.$result['raw_token'],
        ], status: 201);
    }

    public function resend(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorize('resend', $invitation);

        $this->service->resend($invitation);

        return $this->data($this->row($invitation));
    }

    public function revoke(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorize('revoke', $invitation);

        $this->service->revoke($invitation, $request->user());

        return $this->data($this->row($invitation));
    }

    private function row(Invitation $i): array
    {
        return [
            'id' => $i->id,
            'status' => $i->status,
            'email' => $i->email,
            'name' => $i->name,
            'role' => $i->role,
            'expires_at' => $i->expires_at?->toIso8601String(),
        ];
    }
}
