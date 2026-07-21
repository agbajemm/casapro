<?php

namespace App\Modules\Community\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Community\Events\DocumentAdded;
use App\Modules\Community\Http\Requests\StoreDocumentRequest;
use App\Modules\Community\Models\Document;
use App\Modules\Community\Support\CommunityAccess;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

/**
 * Document vault (community.md, checklist items 13 and 14). Estate-scope docs are
 * visible to all residents; per-unit docs only to that unit's active occupants,
 * checked at signed-URL issue time. GET /documents/{id} returns a short-TTL signed
 * URL (never the bytes) and rides throttle.credential-reveal. The bytes themselves
 * are served from the separate signed download route.
 */
class DocumentController extends ApiController
{
    use HandlesModuleAuth;

    private const SIGNED_TTL_MINUTES = 5;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Document::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $user = $request->user();
        $manages = CommunityAccess::manages($user);
        $ownUnitIds = $this->ownUnitIds($request);
        $scope = (string) $request->query('scope', '');

        $query = Document::query()->orderByDesc('id');

        if ($scope === 'estate') {
            $query->where('scope', 'estate');
        } elseif ($scope === 'unit') {
            $query->where('scope', 'unit');
            if (! $manages) {
                // Unit docs are filtered to the caller's own units.
                $query->whereIn('unit_id', $ownUnitIds ?: [0]);
            }
        } elseif (! $manages) {
            // No scope filter: estate docs plus the caller's own unit docs.
            $query->where(function ($q) use ($ownUnitIds) {
                $q->where('scope', 'estate')
                    ->orWhere(fn ($qq) => $qq->where('scope', 'unit')->whereIn('unit_id', $ownUnitIds ?: [0]));
            });
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Document $d) => $this->summary($d),
        );
    }

    public function store(StoreDocumentRequest $request, AutomationDispatcher $dispatcher): JsonResponse
    {
        if (! $this->allows($request, 'create', Document::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $document = Document::create([
            'uploaded_by' => $request->user()->id,
            'scope' => $data['scope'],
            'unit_id' => $data['scope'] === 'unit' ? ($data['unit_id'] ?? null) : null,
            'name' => $data['name'],
            'stored_path' => $data['upload_token'],
            'mime' => $data['mime'] ?? null,
            'size_bytes' => $data['size_bytes'] ?? null,
        ]);

        $dispatcher->dispatch(new DocumentAdded((int) $document->estate_id, [
            'document_id' => $document->id,
            'scope' => $document->scope,
        ]));

        return $this->data($this->summary($document), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $document = Document::find($id);

        if (! $document) {
            return $this->error('not_found', 'Document not found.', [], 404);
        }

        // Membership/ownership is checked HERE, at signed-URL issue time.
        if (! $this->allows($request, 'view', $document)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $signedUrl = URL::temporarySignedRoute(
            'community.documents.download',
            now()->addMinutes(self::SIGNED_TTL_MINUTES),
            ['id' => $document->id],
        );

        return $this->data([
            'id' => $document->id,
            'scope' => $document->scope,
            'unit_id' => $document->unit_id,
            'name' => $document->name,
            'signed_url' => $signedUrl,
        ]);
    }

    public function destroy(Request $request, int $id, AuditWriter $audit): JsonResponse
    {
        $document = Document::find($id);

        if (! $document) {
            return $this->error('not_found', 'Document not found.', [], 404);
        }

        if (! $this->allows($request, 'delete', $document)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $document->delete();

        $audit->write(
            action: 'document.deleted',
            estateId: (int) $document->estate_id,
            actorId: $request->user()->id,
            subjectType: Document::class,
            subjectId: $document->id,
            payload: ['scope' => $document->scope],
        );

        return $this->data(['id' => $document->id, 'deleted' => true]);
    }

    /**
     * Serve the bytes from the short-TTL signed route. The signature (verified by the
     * `signed` middleware) is the authorization; the file is delivered as an
     * attachment with nosniff.
     */
    public function download(Request $request, int $id): Response
    {
        $document = Document::withoutGlobalScope('estate')->find($id);

        if (! $document) {
            return response('Not found.', 404);
        }

        return response('', 200, [
            'Content-Type' => $document->mime ?: 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.addslashes((string) $document->name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array<int,int> the caller's active unit ids in the current estate */
    private function ownUnitIds(Request $request): array
    {
        $estateId = (int) app(\App\Support\Tenancy\TenantContext::class)->id();

        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->pluck('unit_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function summary(Document $d): array
    {
        return [
            'id' => $d->id,
            'scope' => $d->scope,
            'unit_id' => $d->unit_id,
            'name' => $d->name,
            'mime' => $d->mime,
            'size_bytes' => $d->size_bytes,
            'created_at' => $d->created_at?->toIso8601String(),
        ];
    }
}
