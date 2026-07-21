<?php

namespace App\Modules\Community\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Community\Contracts\BroadcastComposer;
use App\Modules\Community\Events\BroadcastSent;
use App\Modules\Community\Http\Requests\AiDraftRequest;
use App\Modules\Community\Http\Requests\SegmentPreviewRequest;
use App\Modules\Community\Http\Requests\StoreBroadcastRequest;
use App\Modules\Community\Models\Broadcast;
use App\Modules\Community\Models\BroadcastDelivery;
use App\Modules\Community\Notifications\BroadcastSentNotification;
use App\Modules\Community\Services\SegmentResolver;
use App\Modules\Community\Support\HtmlSanitizer;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\NotificationWriter;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Broadcasts (community.md). Management composes once and fans out to in-app + email.
 * The segment preview counts server-side (never the full list); send advances
 * draft -> sent under a row lock so a replay cannot double-fan-out (SEC-P2-08).
 */
class BroadcastController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Broadcast::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Broadcast::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Broadcast $b) => $this->summary($b),
        );
    }

    public function store(StoreBroadcastRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', Broadcast::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $broadcast = Broadcast::create([
            'created_by' => $request->user()->id,
            'title' => $data['title'],
            'body' => HtmlSanitizer::clean($data['body'] ?? null),
            'segment' => $data['segment'] ?? null,
            'status' => 'draft',
        ]);

        return $this->data($this->detail($broadcast), status: 201);
    }

    public function segmentPreview(SegmentPreviewRequest $request, SegmentResolver $resolver): JsonResponse
    {
        if (! $this->allows($request, 'preview', Broadcast::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $estateId = (int) app(TenantContext::class)->id();

        return $this->data($resolver->preview($estateId, (array) ($request->validated()['segment'] ?? [])));
    }

    public function send(
        Request $request,
        int $id,
        SegmentResolver $resolver,
        AutomationDispatcher $dispatcher,
        NotificationWriter $writer,
    ): JsonResponse {
        $broadcast = Broadcast::find($id);

        if (! $broadcast) {
            return $this->error('not_found', 'Broadcast not found.', [], 404);
        }

        if (! $this->allows($request, 'send', $broadcast)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $estateId = (int) $broadcast->estate_id;

        // Advance draft -> sent under a row lock; a replayed send is a 409 no-op.
        $result = DB::transaction(function () use ($broadcast, $resolver, $estateId) {
            $locked = Broadcast::query()->lockForUpdate()->find($broadcast->id);

            if ($locked->status === 'sent') {
                return ['conflict' => true];
            }

            $recipients = $resolver->recipients($estateId, (array) ($locked->segment ?? []));

            foreach ($recipients as $r) {
                foreach (['in_app', 'email'] as $channel) {
                    BroadcastDelivery::create([
                        'estate_id' => $estateId,
                        'broadcast_id' => $locked->id,
                        'user_id' => $r['user_id'],
                        'channel' => $channel,
                        'status' => 'sent',
                    ]);
                }
            }

            $locked->forceFill([
                'status' => 'sent',
                'recipient_count' => $recipients->count(),
                'sent_at' => now(),
                'sent_by' => request()->user()->id,
            ])->save();

            return ['conflict' => false, 'recipients' => $recipients, 'broadcast' => $locked];
        });

        if ($result['conflict']) {
            return $this->error('conflict', 'This broadcast has already been sent.', [], 409);
        }

        /** @var Broadcast $sent */
        $sent = $result['broadcast'];

        // Personal in-app notice per recipient (quiet-by-default, no email).
        foreach ($result['recipients'] as $r) {
            (new BroadcastSentNotification($estateId, (int) $sent->id, (string) $sent->title))
                ->deliver($writer, (int) $r['user_id']);
        }

        $dispatcher->dispatch(new BroadcastSent($estateId, [
            'broadcast_id' => $sent->id,
            'recipient_count' => (int) $sent->recipient_count,
        ]));

        return $this->data($this->detail($sent->refresh()));
    }

    public function aiDraft(AiDraftRequest $request, BroadcastComposer $composer): JsonResponse
    {
        if (! $this->allows($request, 'create', Broadcast::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $estateId = (int) app(TenantContext::class)->id();

        // The composer NEVER throws for a missing key; it returns the degraded
        // payload with status "ai_disabled", surfaced as a 200 (not an error).
        $draft = $composer->draft($estateId, $request->validated()['bullets']);

        return $this->data($draft);
    }

    private function summary(Broadcast $b): array
    {
        return [
            'id' => $b->id,
            'title' => $b->title,
            'status' => $b->status,
            'recipient_count' => $b->recipient_count,
            'sent_at' => $b->sent_at?->toIso8601String(),
            'created_at' => $b->created_at?->toIso8601String(),
        ];
    }

    private function detail(Broadcast $b): array
    {
        return $this->summary($b) + [
            'body' => $b->body,
            'segment' => $b->segment,
            'created_by' => $b->created_by,
        ];
    }
}
