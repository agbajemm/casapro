<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\DeletionRequest;
use App\Modules\Core\Models\UserDevice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * NDPR anonymize-not-delete (core.md 2.7, SECURITY.md 14.3). PII on the user row
 * is replaced with a stable pseudonym; wallet, invoice, payment, deposit, and
 * audit integers and references are preserved so ledger and hash-chain integrity
 * survive.
 */
class AnonymizationService
{
    public function __construct(private AuditWriter $audit) {}

    public function anonymize(DeletionRequest $requestRow, User $actor): DeletionRequest
    {
        $pseudonym = 'user_'.substr(hash('sha256', $requestRow->user_id.'|'.Str::random(8)), 0, 8);

        DB::transaction(function () use ($requestRow, $pseudonym) {
            $user = User::find($requestRow->user_id);
            if ($user) {
                $user->forceFill([
                    'name' => $pseudonym,
                    'email' => $pseudonym.'@anonymized.casaproos.local',
                    'phone' => null,
                    'avatar_path' => null,
                    'password' => bin2hex(random_bytes(24)),
                ])->save();

                // Revoke all tokens and destroy the push device registry (PII)
                // on anonymization.
                $user->tokens()->delete();
                UserDevice::where('user_id', $user->id)->delete();
            }

            $requestRow->forceFill([
                'status' => 'anonymized',
                'pseudonym' => $pseudonym,
                'handled_at' => now(),
            ])->save();
        });

        $this->audit->write(
            action: 'ndpr.anonymized',
            estateId: $requestRow->estate_id,
            actorId: $actor->id,
            subjectType: 'user',
            subjectId: $requestRow->user_id,
            payload: ['pseudonym' => $pseudonym, 'preserved' => ['wallet', 'invoices', 'payments', 'deposits', 'audit_logs']],
        );

        return $requestRow;
    }
}
