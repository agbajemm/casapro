<?php

namespace App\Modules\Utilities\Services;

use App\Modules\Utilities\Contracts\MeterVisionService;

/**
 * Default binding for the Meter Snap seam. Reports disabled whenever no Anthropic
 * key is configured, so the platform runs and tests stay green with zero AI keys
 * (CLAUDE.md, CONVENTIONS "AI-degraded responses"). B6 binds the real service.
 */
class FakeMeterVisionService implements MeterVisionService
{
    public function isEnabled(): bool
    {
        return (bool) config('ai.key');
    }

    public function queueSnap(int $estateId, int $meterId, string $imagePath): array
    {
        return ['status' => $this->isEnabled() ? 'queued' : 'ai_disabled'];
    }
}
