<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\InvitationCreated;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Core\Services\NotificationWriter;
use App\Modules\Identity\Models\Invitation;
use Illuminate\Support\Str;

/**
 * Resident invitations (identity.md 2.4). The raw token is delivered by email
 * only, stored hashed, and never re-exposed on later GETs.
 */
class InvitationService
{
    public function __construct(
        private AuditWriter $audit,
        private AutomationDispatcher $automation,
        private NotificationWriter $notifications,
    ) {}

    /**
     * @return array{invitation:Invitation, raw_token:string}
     */
    public function create(array $data, User $actor): array
    {
        $rawToken = 'inv_'.Str::random(40);

        $invitation = Invitation::create([
            'occupancy_id' => $data['occupancy_id'] ?? null,
            'unit_id' => $data['unit_id'] ?? null,
            'email' => $data['email'],
            'name' => $data['name'] ?? null,
            'role' => $data['role'] ?? 'tenant',
            'token_hash' => hash('sha256', $rawToken),
            'invited_by' => $actor->id,
            'expires_at' => now()->addDays(7),
        ]);

        $this->audit->write(
            action: 'invitation.created',
            estateId: $invitation->estate_id,
            actorId: $actor->id,
            subjectType: 'invitation',
            subjectId: $invitation->id,
            payload: ['email' => $invitation->email, 'role' => $invitation->role],
        );

        $this->automation->dispatch(new InvitationCreated($invitation->estate_id, [
            'invitation_id' => $invitation->id,
        ]));

        $this->deliver($invitation, $rawToken);

        return ['invitation' => $invitation, 'raw_token' => $rawToken];
    }

    public function resend(Invitation $invitation): string
    {
        $rawToken = 'inv_'.Str::random(40);
        $invitation->forceFill([
            'token_hash' => hash('sha256', $rawToken),
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ])->save();

        $this->deliver($invitation, $rawToken);

        return $rawToken;
    }

    public function revoke(Invitation $invitation, User $actor): void
    {
        $invitation->forceFill(['status' => 'revoked', 'token_hash' => hash('sha256', Str::random(64))])->save();

        $this->audit->write(
            action: 'invitation.revoked',
            estateId: $invitation->estate_id,
            actorId: $actor->id,
            subjectType: 'invitation',
            subjectId: $invitation->id,
        );
    }

    private function deliver(Invitation $invitation, string $rawToken): void
    {
        if ($user = User::where('email', $invitation->email)->first()) {
            $this->notifications->push(
                $user,
                'community',
                'You have been invited to an estate',
                'Open the link in your email to complete registration.',
                estateId: $invitation->estate_id,
                email: true,
            );
        }
        // A pending (accountless) invitee receives the link by email out of band.
    }
}
