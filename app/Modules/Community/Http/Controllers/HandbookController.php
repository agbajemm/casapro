<?php

namespace App\Modules\Community\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Community\Http\Requests\UpdateHandbookRequest;
use App\Modules\Community\Models\HandbookPage;
use App\Modules\Community\Support\HtmlSanitizer;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Estate handbook (community.md). Any active member reads pages by slug; management
 * edits (upsert). Bodies are sanitized on write and render only through SanitizedHtml.
 */
class HandbookController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', HandbookPage::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $pages = HandbookPage::query()->orderBy('title')->get();

        return $this->data($pages->map(fn (HandbookPage $p) => $this->summary($p))->all());
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $page = HandbookPage::query()->where('slug', $slug)->first();

        if (! $page) {
            return $this->error('not_found', 'Handbook page not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $page)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($page));
    }

    public function update(Request $request, string $slug, UpdateHandbookRequest $updateRequest): JsonResponse
    {
        if (! $this->allows($request, 'update', HandbookPage::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $updateRequest->validated();
        $estateId = (int) app(TenantContext::class)->id();

        $page = HandbookPage::updateOrCreate(
            ['estate_id' => $estateId, 'slug' => $slug],
            [
                'title' => $data['title'],
                'body' => HtmlSanitizer::clean($data['body'] ?? null),
                'updated_by' => $request->user()->id,
            ],
        );

        return $this->data($this->detail($page));
    }

    private function summary(HandbookPage $p): array
    {
        return [
            'slug' => $p->slug,
            'title' => $p->title,
            'updated_at' => $p->updated_at?->toIso8601String(),
        ];
    }

    private function detail(HandbookPage $p): array
    {
        return $this->summary($p) + [
            'body' => $p->body,
            'updated_by' => $p->updated_by,
        ];
    }
}
