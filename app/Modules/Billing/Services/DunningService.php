<?php

namespace App\Modules\Billing\Services;

use App\Models\User;
use App\Modules\Billing\Events\DunningSent;
use App\Modules\Billing\Models\DunningMessage;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Owns the dunning approval flow and the manual draft path (B2.md note 4). B6's
 * Collections Agent writes AI drafts (source=ai) through the DunningDrafts seam;
 * B2 approves (levels 3 to 5 step-up gated at the controller) and sends under a
 * row lock so a replayed send can never double-send (SEC-P2-08).
 */
class DunningService
{
    public function __construct(
        private AuditWriter $audit,
        private AutomationDispatcher $dispatcher,
    ) {}

    /**
     * Manual draft authored by a manager (the non-AI path B2 owns).
     */
    public function createManualDraft(int $estateId, int $invoiceId, int $toneLevel, string $body, ?string $subject, string $channel, User $author): DunningMessage
    {
        return DunningMessage::create([
            'estate_id' => $estateId,
            'invoice_id' => $invoiceId,
            'tone_level' => $toneLevel,
            'channel' => $channel,
            'subject' => $subject,
            'body' => $body,
            'status' => 'draft',
            'source' => 'manual',
        ]);
    }

    public function approve(DunningMessage $message, User $approver): DunningMessage
    {
        if ($message->status !== 'draft') {
            throw new RuntimeException('not_in_draft_state');
        }

        $message->forceFill([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ])->save();

        $this->audit->write(
            action: 'dunning.approved',
            estateId: $message->estate_id,
            actorId: $approver->id,
            subjectType: DunningMessage::class,
            subjectId: $message->id,
            payload: ['tone_level' => $message->tone_level],
        );

        return $message;
    }

    /**
     * Advance approved -> sent under a row lock. A second call on an already-sent
     * row is a no-op signalled by returning false, which the controller maps to a
     * 409 conflict, never a double-send.
     */
    public function send(DunningMessage $message, User $actor): bool
    {
        return DB::transaction(function () use ($message, $actor) {
            /** @var DunningMessage $locked */
            $locked = DunningMessage::withoutEstateScope()
                ->whereKey($message->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'approved') {
                return false; // already sent, rejected, or not yet approved
            }

            $locked->forceFill([
                'status' => 'sent',
                'sent_at' => now(),
            ])->save();

            $this->audit->write(
                action: 'dunning.sent',
                estateId: $locked->estate_id,
                actorId: $actor->id,
                subjectType: DunningMessage::class,
                subjectId: $locked->id,
                payload: ['tone_level' => $locked->tone_level, 'channel' => $locked->channel],
            );

            $recipient = UnitOccupancy::withoutEstateScope()
                ->whereHas('unit', fn ($q) => $q->where('id', $locked->invoice->unit_id))
                ->value('user_id');

            $this->dispatcher->dispatch(new DunningSent($locked->estate_id, [
                'dunning_id' => $locked->id,
                'invoice_id' => $locked->invoice_id,
                'tone_level' => $locked->tone_level,
                'recipient_user_id' => $recipient,
            ]));

            return true;
        });
    }
}
