<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * In-app notification feed (core.md 3.10). ?after_id delta returns ascending.
 */
class NotificationController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Notification::where('user_id', $request->user()->id);

        if ($afterId = $request->integer('after_id')) {
            $rows = $query->where('id', '>', $afterId)->orderBy('id')->limit(50)->get();
        } else {
            $rows = $query->orderByDesc('id')->limit(25)->get();
        }

        $unread = Notification::where('user_id', $request->user()->id)->whereNull('read_at')->count();

        return $this->data(
            $rows->map(fn (Notification $n) => $this->row($n))->values(),
            ['next_cursor' => null, 'unread_count' => $unread],
        );
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->data([
            'unread_count' => Notification::where('user_id', $request->user()->id)->whereNull('read_at')->count(),
        ]);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        if (! $notification->read_at) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return $this->data(['id' => $notification->id, 'read_at' => $notification->read_at?->toIso8601String()]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return $this->data(['status' => 'all_read']);
    }

    private function row(Notification $n): array
    {
        return [
            'id' => $n->id,
            'category' => $n->category,
            'title' => $n->title,
            'body' => $n->body,
            'deep_link' => $n->deep_link,
            'read_at' => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at?->toIso8601String(),
        ];
    }
}
