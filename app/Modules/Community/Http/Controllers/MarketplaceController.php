<?php

namespace App\Modules\Community\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Community\Events\MarketplaceListingReported;
use App\Modules\Community\Http\Requests\ModerateListingRequest;
use App\Modules\Community\Http\Requests\ReportListingRequest;
use App\Modules\Community\Http\Requests\StoreListingRequest;
use App\Modules\Community\Models\MarketplaceListing;
use App\Modules\Community\Models\MarketplaceReport;
use App\Modules\Community\Support\CommunityAccess;
use App\Modules\Community\Support\HtmlSanitizer;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Community marketplace (community.md, checklist item 16). Any member browses and
 * lists; the seller or a moderator deletes; management moderates. Hidden/removed
 * listings are invisible to residents (excluded from the list, 404 on detail).
 * Descriptions are sanitized on write.
 */
class MarketplaceController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', MarketplaceListing::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        // Residents only ever see approved listings.
        $query = MarketplaceListing::query()
            ->where('status', 'approved')
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (MarketplaceListing $l) => $this->summary($l),
        );
    }

    public function store(StoreListingRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', MarketplaceListing::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $listing = MarketplaceListing::create([
            'seller_id' => $request->user()->id,
            'title' => $data['title'],
            'category' => $data['category'] ?? null,
            'description' => HtmlSanitizer::clean($data['description'] ?? null),
            'price_kobo' => $data['price_kobo'] ?? null,
            'photos' => $data['photos'] ?? null,
            'status' => 'approved',
            'reports_count' => 0,
        ]);

        return $this->data($this->detail($listing), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $listing = MarketplaceListing::find($id);

        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $listing)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        // Hidden/removed listings are invisible to residents; the seller or a
        // moderator may still open them.
        if (! $listing->isVisibleToResidents()
            && (int) $listing->seller_id !== (int) $request->user()->id
            && ! CommunityAccess::manages($request->user(), (int) $listing->estate_id)) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }

        return $this->data($this->detail($listing));
    }

    public function destroy(Request $request, int $id, AuditWriter $audit): JsonResponse
    {
        $listing = MarketplaceListing::find($id);

        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }

        if (! $this->allows($request, 'delete', $listing)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $listing->delete();

        $audit->write(
            action: 'marketplace.listing_deleted',
            estateId: (int) $listing->estate_id,
            actorId: $request->user()->id,
            subjectType: MarketplaceListing::class,
            subjectId: $listing->id,
            payload: [],
        );

        return $this->data(['id' => $listing->id, 'deleted' => true]);
    }

    public function report(Request $request, int $id, ReportListingRequest $reportRequest, AutomationDispatcher $dispatcher): JsonResponse
    {
        $listing = MarketplaceListing::find($id);

        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }

        if (! $this->allows($request, 'report', $listing)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        MarketplaceReport::create([
            'estate_id' => $listing->estate_id,
            'listing_id' => $listing->id,
            'reporter_id' => $request->user()->id,
            'reason' => $reportRequest->validated()['reason'] ?? null,
            'status' => 'open',
        ]);

        $listing->increment('reports_count');

        $dispatcher->dispatch(new MarketplaceListingReported((int) $listing->estate_id, [
            'listing_id' => $listing->id,
        ]));

        return $this->data(['id' => $listing->id, 'reported' => true], status: 201);
    }

    public function moderate(Request $request, int $id, ModerateListingRequest $moderateRequest, AuditWriter $audit): JsonResponse
    {
        $listing = MarketplaceListing::find($id);

        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }

        if (! $this->allows($request, 'moderate', $listing)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $action = $moderateRequest->validated()['action'];
        $status = match ($action) {
            'approve' => 'approved',
            'hide' => 'hidden',
            'remove' => 'removed',
        };

        $listing->forceFill(['status' => $status])->save();

        // An open report is resolved once a moderator acts.
        MarketplaceReport::query()->where('listing_id', $listing->id)
            ->where('status', 'open')->update(['status' => 'resolved']);

        $audit->write(
            action: 'marketplace.listing_moderated',
            estateId: (int) $listing->estate_id,
            actorId: $request->user()->id,
            subjectType: MarketplaceListing::class,
            subjectId: $listing->id,
            payload: ['action' => $action, 'status' => $status],
        );

        return $this->data($this->detail($listing));
    }

    private function summary(MarketplaceListing $l): array
    {
        return [
            'id' => $l->id,
            'title' => $l->title,
            'category' => $l->category,
            'price_kobo' => $l->price_kobo,
            'status' => $l->status,
            'seller_id' => $l->seller_id,
            'created_at' => $l->created_at?->toIso8601String(),
        ];
    }

    private function detail(MarketplaceListing $l): array
    {
        return $this->summary($l) + [
            'description' => $l->description,
            'photos' => $l->photos ?? [],
            'reports_count' => (int) $l->reports_count,
        ];
    }
}
