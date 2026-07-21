<?php

namespace App\Modules\Shortlet\Seams;

use App\Modules\Access\Models\AccessCode;
use App\Modules\Access\Services\AccessCodeService;
use App\Modules\Shortlet\Seams\Support\ResolvesSeamActor;

/**
 * Real GateCodeMinter over B3 Access (integration adapter, orchestrator-sanctioned
 * in B5's namespace). Delegates to the B3 AccessCodeService, which mints/revokes
 * the actual access_codes row and writes its own audit_logs row. B5 keeps only the
 * returned reference; the plaintext code lives past this boundary only inside the
 * booking's encrypted stayer_secrets (the single reveal boundary).
 */
class AccessGateCodeMinter implements GateCodeMinter
{
    use ResolvesSeamActor;

    public function __construct(private AccessCodeService $codes) {}

    public function mintStayCode(int $estateId, int $unitId, string $windowStart, string $windowEnd, ?int $maxUses = null): array
    {
        // A stay code is used repeatedly (in/out) across the booking window: a
        // capped multi-use when a cap is given, otherwise recurring (unlimited
        // within the window).
        $code = $this->codes->mint($this->seamActor($estateId), $estateId, [
            'type' => $maxUses === null ? 'recurring' : 'multi',
            'purpose' => 'stayer',
            'unit_id' => $unitId,
            'starts_at' => $windowStart,
            'ends_at' => $windowEnd,
            'max_uses' => $maxUses,
        ]);

        return [
            'code' => $code->code,
            'qr_token' => (string) ($code->getAttribute('qr_token_plain') ?? ''),
            'reference' => 'ac_'.$code->id,
            'window_start' => $windowStart,
            'window_end' => $windowEnd,
            'max_uses' => $maxUses,
        ];
    }

    public function mintTourPreclearance(int $estateId, ?int $unitId, string $windowStart, string $windowEnd): array
    {
        // Single-use gate pre-clearance for a scheduled tour visit (purpose "tour").
        $code = $this->codes->mint($this->seamActor($estateId), $estateId, [
            'type' => 'single',
            'purpose' => 'tour',
            'unit_id' => $unitId,
            'starts_at' => $windowStart,
            'ends_at' => $windowEnd,
        ]);

        return [
            'code' => $code->code,
            'qr_token' => (string) ($code->getAttribute('qr_token_plain') ?? ''),
            'reference' => 'ac_'.$code->id,
            'window_start' => $windowStart,
            'window_end' => $windowEnd,
            'max_uses' => 1,
        ];
    }

    public function revoke(int $estateId, string $reference): void
    {
        $id = $this->idFromReference($reference);
        if ($id === null) {
            return;
        }

        $code = AccessCode::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->find($id);

        if ($code) {
            $this->codes->revoke($this->seamActor($estateId), $code);
        }
    }
}
