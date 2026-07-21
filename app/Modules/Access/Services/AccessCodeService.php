<?php

namespace App\Modules\Access\Services;

use App\Models\User;
use App\Modules\Access\Events\AccessCodeCreated;
use App\Modules\Access\Models\AccessCode;
use App\Modules\Access\Support\SignedToken;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Support\Facades\Config;

/**
 * Access code minting and revocation (access.md 2.1, 3.1, SECURITY.md 5). Codes
 * are 6 digits in short single/limited-use windows: brute force is mathematically
 * unattractive. The 6-digit is encrypted at rest and looked up by a keyed HMAC;
 * the QR token is HMAC-signed and stored only as a lookup hash.
 */
class AccessCodeService
{
    public function __construct(
        private AuditWriter $audit,
        private AutomationDispatcher $automation,
    ) {}

    /**
     * @param  array<string,mixed>  $data
     */
    public function mint(User $actor, int $estateId, array $data): AccessCode
    {
        $code = $this->uniqueCode($estateId);
        $signed = SignedToken::issue('gate');

        $maxUses = match ($data['type']) {
            'single' => 1,
            'multi' => $data['max_uses'] ?? null,
            default => $data['max_uses'] ?? null, // recurring: null = unlimited within window
        };

        $access = AccessCode::create([
            'estate_id' => $estateId,
            'unit_id' => $data['unit_id'] ?? null,
            'occupancy_id' => $data['occupancy_id'] ?? null,
            'created_by' => $actor->id,
            'visitor_id' => $data['visitor_id'] ?? null,
            'type' => $data['type'],
            'purpose' => $data['purpose'],
            'code' => $code,
            'code_hash' => $this->codeHash($estateId, $code),
            'qr_token_hash' => $signed['hash'],
            'status' => 'active',
            'starts_at' => $data['starts_at'] ?? now(),
            'ends_at' => $data['ends_at'] ?? null,
            'schedule' => $data['schedule'] ?? null,
            'uses' => 0,
            'max_uses' => $maxUses,
        ]);

        // Stash the plaintext qr token for the response only (never persisted).
        $access->setAttribute('qr_token_plain', $signed['token']);

        $this->audit->write(
            action: 'access_code.created',
            estateId: $estateId,
            actorId: $actor->id,
            subjectType: 'access_code',
            subjectId: $access->id,
            payload: ['type' => $access->type, 'purpose' => $access->purpose, 'unit_id' => $access->unit_id],
        );

        $this->automation->dispatch(new AccessCodeCreated($estateId, [
            'code_id' => $access->id, 'type' => $access->type, 'unit_id' => $access->unit_id,
        ]));

        return $access;
    }

    public function revoke(User $actor, AccessCode $code): void
    {
        if ($code->status === 'revoked') {
            return;
        }

        $code->status = 'revoked';
        $code->save();

        $this->audit->write(
            action: 'access_code.revoked',
            estateId: $code->estate_id,
            actorId: $actor->id,
            subjectType: 'access_code',
            subjectId: $code->id,
            payload: ['type' => $code->type],
        );
    }

    /** Void every active resident-owned code on a closing/closed occupancy. */
    public function voidForOccupancy(int $occupancyId): int
    {
        $count = 0;
        $codes = AccessCode::withoutEstateScope()
            ->where('occupancy_id', $occupancyId)
            ->where('status', 'active')
            ->get();

        foreach ($codes as $code) {
            $code->status = 'revoked';
            $code->save();

            $this->audit->write(
                action: 'access_code.revoked',
                estateId: $code->estate_id,
                actorId: null,
                actorKind: 'system',
                subjectType: 'access_code',
                subjectId: $code->id,
                payload: ['cause' => 'occupancy_closed', 'occupancy_id' => $occupancyId],
            );
            $count++;
        }

        return $count;
    }

    public function codeHash(int $estateId, string $code): string
    {
        return hash_hmac('sha256', $estateId.'|'.$code, $this->key());
    }

    private function uniqueCode(int $estateId): string
    {
        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $hash = $this->codeHash($estateId, $code);
            $collision = AccessCode::withoutEstateScope()
                ->where('estate_id', $estateId)
                ->where('code_hash', $hash)
                ->where('status', 'active')
                ->exists();
        } while ($collision);

        return $code;
    }

    private function key(): string
    {
        $key = (string) Config::get('app.key');

        return str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7)) : $key;
    }
}
