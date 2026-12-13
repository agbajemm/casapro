<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Http\Requests\CreateDunningDraftRequest;
use App\Modules\Billing\Models\DunningMessage;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\DunningService;
use App\Modules\Billing\Support\Access;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dunning ladder (billing.md). Drafts are system or manager authored; B2 owns the
 * manager approve (step-up for tone levels 3 to 5) and the row-locked send. A
 * replayed send is a 409 conflict, never a double-send (SEC-P2-08).
 */
class DunningController extends ApiController
{
    use HandlesModuleAuth;

    public function drafts(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', DunningMessage::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = DunningMessage::query()->orderByDesc('id');

        if ($request->filled('tone_level')) {
            $query->where('tone_level', $request->integer('tone_level'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (DunningMessage $m) => $this->present($m),
        );
    }

    public function storeManual(CreateDunningDraftRequest $request, DunningService $service): JsonResponse
    {
        if (! $this->allows($request, 'create', DunningMessage::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        if (! Invoice::whereKey($data['invoice_id'])->exists()) {
            return $this->error('validation_failed', 'Unknown invoice.', ['invoice_id' => 'not_found'], 422);
        }

        $draft = $service->createManualDraft(
            estateId: Access::estateId(),
            invoiceId: $data['invoice_id'],
            toneLevel: $data['tone_level'],
            body: $data['body'],
            subject: $data['subject'] ?? null,
            channel: $data['channel'],
            author: $request->user(),
        );

        return $this->data($this->present($draft), status: 201);
    }

    public function approve(Request $request, int $id, DunningService $service): JsonResponse
    {
        $message = DunningMessage::find($id);

        if (! $message) {
            return $this->error('not_found', 'Dunning draft not found.', [], 404);
        }

        if (! $this->allows($request, 'approve', DunningMessage::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        // Step-up is required for tone levels 3 to 5 (SECURITY.md 3, billing.md).
        if ($message->requiresStepUp() && ! $this->steppedUp($request)) {
            return $this->error('forbidden', 'Step-up authentication required.', ['step_up' => 'required'], 403);
        }

        if ($message->status !== 'draft') {
            return $this->error('conflict', 'Draft is not in an approvable state.', [], 409);
        }

        $service->approve($message, $request->user());

        return $this->data([
            'id' => $message->id,
            'status' => $message->status,
            'approved_by' => $message->approved_by,
            'tone_level' => (int) $message->tone_level,
        ]);
    }

    public function send(Request $request, int $id, DunningService $service): JsonResponse
    {
        $message = DunningMessage::find($id);

        if (! $message) {
            return $this->error('not_found', 'Dunning draft not found.', [], 404);
        }

        if (! $this->allows($request, 'send', DunningMessage::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $sent = $service->send($message, $request->user());

        if (! $sent) {
            return $this->error('conflict', 'Draft has already been sent or is not approved.', [], 409);
        }

        return $this->data(['id' => $message->id, 'status' => 'sent']);
    }

    private function present(DunningMessage $m): array
    {
        return [
            'id' => $m->id,
            'invoice_id' => $m->invoice_id,
            'tone_level' => (int) $m->tone_level,
            'channel' => $m->channel,
            'subject' => $m->subject,
            'body' => $m->body,
            'status' => $m->status,
            'source' => $m->source,
            'approved_by' => $m->approved_by,
            'sent_at' => $m->sent_at?->toIso8601String(),
        ];
    }
}
