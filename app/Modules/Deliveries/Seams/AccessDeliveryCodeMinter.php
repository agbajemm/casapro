<?php

namespace App\Modules\Deliveries\Seams;

use App\Modules\Access\Services\AccessCodeService;
use App\Modules\Deliveries\Seams\Support\ResolvesSeamActor;

/**
 * Real DeliveryCodeMinter over B3 Access (integration adapter in B10's namespace,
 * orchestrator-sanctioned). Delegates to the B3 AccessCodeService, which mints the
 * actual access_codes row (encrypted 6-digit at rest, keyed-HMAC lookup, HMAC signed
 * QR) and writes its own access_code.created audit row. B10 keeps only the returned
 * id; the plaintext code/QR exist only in the mint response.
 */
class AccessDeliveryCodeMinter implements DeliveryCodeMinter
{
    use ResolvesSeamActor;

    public function __construct(private AccessCodeService $codes) {}

    public function mintDeliveryCode(int $estateId, int $unitId, string $windowStart, string $windowEnd, ?int $maxUses = 1): array
    {
        // Single-use for a one-off; a bounded multi-use for a recurring saved vendor.
        $code = $this->codes->mint($this->seamActor($estateId), $estateId, [
            'type' => $maxUses === 1 ? 'single' : 'multi',
            'purpose' => 'delivery',
            'unit_id' => $unitId,
            'starts_at' => $windowStart,
            'ends_at' => $windowEnd,
            'max_uses' => $maxUses,
        ]);

        return [
            'id' => (int) $code->id,
            'code' => (string) $code->code,
            'qr_token' => (string) ($code->getAttribute('qr_token_plain') ?? ''),
            'purpose' => 'delivery',
            'type' => $code->type,
            'max_uses' => $code->max_uses,
            'starts_at' => $windowStart,
            'ends_at' => $windowEnd,
        ];
    }
}
