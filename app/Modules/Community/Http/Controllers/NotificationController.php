<?php

namespace App\Modules\Community\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Community\Http\Requests\MarkNotificationsReadRequest;
use App\Modules\Community\Policies\NotificationPolicy;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notification center (community.md). Lists the caller's OWN Laravel notifications
 * from the shared Core store and marks them read. The query is always scoped to the
 * caller's user id, so one recipient can never read or clear another's (checklist
 * item 19). The notifications table is not tenant-scoped (no BelongsToEstate).
 */
class NotificationController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, NotificationPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Notification::query()
            ->where('user_id', $request->user()->id)
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('id');

        $page = $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25)));

        return $this->paginated($page, fn (Notification $n) => [
            'id' => $n->id,
            'category' => $n->category,
            'title' => $n->title,
            'body' => $n->body,
            'deep_link' => $n->deep_link,
            'read_at' => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at?->toIso8601String(),
        ], ['unread_count' => Notification::query()->where('user_id', $request->user()->id)->whereNull('read_at')->count()]);
    }

    public function read(MarkNotificationsReadRequest $request): JsonResponse
    {
        if (! $this->policyAllows($request, NotificationPolicy::class, 'markRead')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $query = Notification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at');

        if (! ($data['all'] ?? false)) {
            $ids = $data['ids'] ?? [];
            $query->whereIn('id', $ids ?: [0]);
        }

        $marked = $query->update(['read_at' => now()]);

        return $this->data(['marked' => $marked]);
    }
}
