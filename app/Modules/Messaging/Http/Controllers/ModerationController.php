<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Models\MessageReport;
use App\Modules\Messaging\Policies\ChannelPolicy;
use App\Modules\Messaging\Policies\MessagePolicy;
use App\Modules\Messaging\Policies\ReportPolicy;
use App\Modules\Messaging\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Console moderation surface (B8 web console variant): report queue, pin, and
 * per-channel slow mode. Hard-delete of any message lives on the message
 * endpoint (DELETE /messages/{id} data.hard).
 */
class ModerationController extends ApiController
{
    public function __construct(private MessageService $service) {}

    /** GET /moderation/reports: the channel-admin/manager moderation queue. */
    public function reports(Request $request): JsonResponse
    {
        if (! app(ReportPolicy::class)->viewAny($request->user())) {
            abort(403, 'You cannot view the moderation queue.');
        }

        $status = $request->query('status', 'open');

        $reports = MessageReport::when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (MessageReport $r) => [
                'id' => $r->id,
                'message_id' => $r->message_id,
                'reporter_id' => $r->reporter_id,
                'reason' => $r->reason,
                'ai_triage' => $r->ai_triage,
                'status' => $r->status,
                'created_at' => $r->created_at?->toIso8601String(),
            ]);

        return $this->data($reports);
    }

    /** POST /moderation/reports/{report}/resolve. */
    public function resolveReport(Request $request, MessageReport $report): JsonResponse
    {
        $message = $report->message;
        if (! $message || ! app(ReportPolicy::class)->resolve($request->user(), $message)) {
            abort(403, 'You cannot resolve this report.');
        }

        $validated = $request->validate([
            'data.status' => ['required', 'in:actioned,dismissed,reviewing'],
        ]);

        $report->update([
            'status' => $validated['data']['status'],
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        return $this->data(['id' => $report->id, 'status' => $report->status]);
    }

    /** POST /messages/{id}/pin: channel admin pins/unpins. */
    public function pin(Request $request, Message $message): JsonResponse
    {
        if (! app(MessagePolicy::class)->pin($request->user(), $message)) {
            abort(403, 'Only a channel admin can pin messages.');
        }

        $pinned = (bool) $request->input('data.pinned', true);
        $this->service->setPinned($message, $pinned);

        return $this->data(['id' => $message->id, 'pinned_at' => $message->pinned_at?->toIso8601String()]);
    }

    /** PATCH /channels/{id}/slow-mode: channel admin sets the per-message window. */
    public function slowMode(Request $request, Channel $channel): JsonResponse
    {
        if (! app(ChannelPolicy::class)->moderate($request->user(), $channel)) {
            abort(403, 'Only a channel admin can set slow mode.');
        }

        $validated = $request->validate([
            'data.seconds' => ['required', 'integer', 'min:0', 'max:3600'],
        ]);

        $channel->update(['slow_mode_seconds' => (int) $validated['data']['seconds']]);

        return $this->data(['id' => $channel->id, 'slow_mode_seconds' => $channel->slow_mode_seconds]);
    }
}
