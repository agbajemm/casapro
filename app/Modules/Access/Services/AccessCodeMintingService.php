<?php

namespace App\Modules\Access\Services;

use App\Models\User;
use App\Modules\AI\Contracts\AccessCodeMinting;
use App\Modules\Access\Support\Access;

/**
 * Real AccessCodeMinting over the B3 minting service (binds over B6's stub). The
 * concierge create_access_code tool mints only for a unit the caller occupies,
 * exactly as the REST controller would; a model-named unit the caller does not
 * occupy is refused (SECURITY.md 12.3).
 */
class AccessCodeMintingService implements AccessCodeMinting
{
    public function __construct(private AccessCodeService $codes) {}

    public function mintForCaller(User $caller, int $estateId, array $params): array
    {
        $unitId = (int) ($params['unit_id'] ?? 0);

        // Re-check object scope inside the tool exactly as a controller would.
        if (! Access::occupiesUnit($caller, $unitId, $estateId)) {
            throw new \RuntimeException('Caller does not occupy the named unit.');
        }

        $code = $this->codes->mint($caller, $estateId, [
            'type' => 'single',
            'purpose' => $params['purpose'] ?? 'visitor',
            'unit_id' => $unitId,
            'starts_at' => $params['valid_from'] ?? now()->toIso8601String(),
            'ends_at' => $params['valid_to'] ?? now()->addDay()->toIso8601String(),
        ]);

        return [
            'code' => $code->code,
            'valid_from' => $code->starts_at?->toIso8601String() ?? '',
            'valid_to' => $code->ends_at?->toIso8601String() ?? '',
            'deep_link' => '/access-codes',
        ];
    }
}
