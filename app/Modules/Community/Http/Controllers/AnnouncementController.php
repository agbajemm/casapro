<?php

namespace App\Modules\Community\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Community\Events\AnnouncementPosted;
use App\Modules\Community\Http\Requests\StoreAnnouncementRequest;
use App\Modules\Community\Models\Announcement;
use App\Modules\Community\Notifications\AnnouncementPostedNotification;
use App\Modules\Community\Support\HtmlSanitizer;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\NotificationWriter;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Announcements feed (community.md). Any active member reads newest-first with
 * cursor pagination; management posts. Bodies are sanitized on write.
 */
class AnnouncementController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Announcement::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Announcement::query()
            ->orderByDesc('pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Announcement $a) => $this->summary($a),
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $announcement = Announcement::find($id);

        if (! $announcement) {
            return $this->error('not_found', 'Announcement not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $announcement)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($announcement));
    }

    public function store(
        StoreAnnouncementRequest $request,
        AutomationDispatcher $dispatcher,
        NotificationWriter $writer,
    ): JsonResponse {
        if (! $this->allows($request, 'create', Announcement::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $announcement = Announcement::create([
            'posted_by' => $request->user()->id,
            'title' => $data['title'],
            'body' => HtmlSanitizer::clean($data['body'] ?? null),
            'pinned' => (bool) ($data['pinned'] ?? false),
            'published_at' => now(),
        ]);

        $estateId = (int) $announcement->estate_id;

        $this->fanOut($estateId, $announcement, (int) $request->user()->id, $writer);

        $dispatcher->dispatch(new AnnouncementPosted($estateId, [
            'announcement_id' => $announcement->id,
        ]));

        return $this->data($this->detail($announcement), status: 201);
    }

    /** Quiet-by-default in-app fan-out to active members (poster excluded). */
    private function fanOut(int $estateId, Announcement $announcement, int $posterId, NotificationWriter $writer): void
    {
        $estate = Estate::find($estateId);

        if (! $estate) {
            return;
        }

        $notification = new AnnouncementPostedNotification($estateId, (int) $announcement->id, (string) $announcement->title);

        $estate->members()->wherePivot('status', 'active')->get()
            ->each(function ($member) use ($notification, $writer, $posterId) {
                if ((int) $member->id === $posterId) {
                    return;
                }
                $notification->deliver($writer, (int) $member->id);
            });
    }

    private function summary(Announcement $a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->title,
            'pinned' => (bool) $a->pinned,
            'published_at' => $a->published_at?->toIso8601String(),
        ];
    }

    private function detail(Announcement $a): array
    {
        return $this->summary($a) + [
            'body' => $a->body,
            'posted_by' => $a->posted_by,
        ];
    }
}
