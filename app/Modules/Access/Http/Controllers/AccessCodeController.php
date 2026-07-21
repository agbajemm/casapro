<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Requests\StoreAccessCodeRequest;
use App\Modules\Access\Models\AccessCode;
use App\Modules\Access\Models\Visitor;
use App\Modules\Access\Services\AccessCodeService;
use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Visitor access codes (access.md 2.1). Create is IDEMPOTENT (EnsureIdempotency on
 * the route). Object-level ownership: a resident sees/revokes only their own codes;
 * management sees estate-wide.
 */
class AccessCodeController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', AccessCode::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $user = $request->user();
        $query = AccessCode::query()->orderByDesc('id');

        if (! Access::manages($user)) {
            $unitIds = Access::occupiedUnitIds($user);
            $query->where(function ($q) use ($user, $unitIds) {
                $q->where('created_by', $user->id);
                if ($unitIds) {
                    $q->orWhereIn('unit_id', $unitIds);
                }
            });
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (AccessCode $c) => $this->present($c),
        );
    }

    public function store(StoreAccessCodeRequest $request, AccessCodeService $service, UploadService $uploads): JsonResponse
    {
        if (! $this->allows($request, 'create', AccessCode::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $user = $request->user();
        $estateId = Access::estateId();

        // Optional visitor profile with a pipeline-checked photo.
        $visitorId = null;
        if (! empty($data['visitor'])) {
            $photoPath = null;
            if (! empty($data['visitor']['photo_upload_token'])) {
                $row = $uploads->consume($user, $data['visitor']['photo_upload_token'], 'gate');
                $photoPath = 'estates/'.$estateId.'/gate/'.$row->id.'.jpg';
            }
            $visitor = Visitor::create([
                'estate_id' => $estateId,
                'created_by' => $user->id,
                'name' => $data['visitor']['name'],
                'phone' => $data['visitor']['phone'] ?? null,
                'photo_path' => $photoPath,
            ]);
            $visitorId = $visitor->id;
        }

        $code = $service->mint($user, $estateId, array_merge($data, ['visitor_id' => $visitorId]));

        return $this->data($this->present($code, includeSecret: true), meta: ['idempotent_replay' => false], status: 201);
    }

    public function show(Request $request, int $code): JsonResponse
    {
        $access = AccessCode::find($code);
        if (! $access) {
            return $this->error('not_found', 'Access code not found.', [], 404);
        }
        if (! $this->allows($request, 'view', $access)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->present($access));
    }

    public function revoke(Request $request, int $code, AccessCodeService $service): JsonResponse
    {
        $access = AccessCode::find($code);
        if (! $access) {
            return $this->error('not_found', 'Access code not found.', [], 404);
        }
        if (! $this->allows($request, 'revoke', $access)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $service->revoke($request->user(), $access);

        return $this->data($this->present($access->refresh()));
    }

    private function present(AccessCode $c, bool $includeSecret = false): array
    {
        $unit = $c->unit;
        $out = [
            'id' => $c->id,
            'type' => $c->type,
            'purpose' => $c->purpose,
            'status' => $c->status,
            'window' => [
                'starts_at' => $c->starts_at?->toIso8601String(),
                'ends_at' => $c->ends_at?->toIso8601String(),
                'schedule' => $c->schedule,
            ],
            'uses' => $c->uses,
            'max_uses' => $c->max_uses,
            'unit' => $unit ? ['id' => $unit->id, 'label' => $unit->label] : null,
            'created_at' => $c->created_at?->toIso8601String(),
        ];

        // The 6-digit and QR token are shown on create (and to owners on read); the
        // qr_token plaintext only exists in memory at mint time.
        if ($includeSecret) {
            $out['code'] = $c->code;
            $out['qr_token'] = $c->getAttribute('qr_token_plain');
        }

        return $out;
    }
}
