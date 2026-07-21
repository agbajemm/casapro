<?php

namespace App\Modules\AI\Services;

use App\Modules\AI\Models\AiCacheEntry;
use Illuminate\Support\Carbon;

/**
 * App-layer AI cache (PLAYBOOK 7B.6). Keyed on
 * sha256(model + prompt_version + input_hash) so deterministic tasks (same photo
 * OCR, same translation, same document extraction) never hit the API twice.
 * TTL plus a bypass flag for deliberate regeneration.
 */
class AiCache
{
    public function key(string $model, string $promptVersion, string $inputHashSource): string
    {
        return hash('sha256', $model.'|'.$promptVersion.'|'.hash('sha256', $inputHashSource));
    }

    /** @return array<string,mixed>|null */
    public function get(int $estateId, string $key): ?array
    {
        $entry = AiCacheEntry::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('cache_key', $key)
            ->where('bypass', false)
            ->first();

        if (! $entry) {
            return null;
        }

        if ($entry->expires_at && $entry->expires_at->isPast()) {
            $entry->delete();

            return null;
        }

        return json_decode($entry->value, true);
    }

    public function put(int $estateId, string $key, string $model, string $promptVersion, array $value, ?int $ttlSeconds = 86400): void
    {
        AiCacheEntry::withoutEstateScope()->updateOrCreate(
            ['estate_id' => $estateId, 'cache_key' => $key],
            [
                'model' => $model,
                'prompt_version' => $promptVersion,
                'value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'bypass' => false,
                'expires_at' => $ttlSeconds ? Carbon::now()->addSeconds($ttlSeconds) : null,
            ],
        );
    }

    /**
     * Remember helper: return cached value or compute, store, and return it.
     * $bypass forces recomputation (regeneration flag).
     *
     * @param  callable():array  $compute
     */
    public function remember(int $estateId, string $model, string $promptVersion, string $inputHashSource, callable $compute, ?int $ttlSeconds = 86400, bool $bypass = false): array
    {
        $key = $this->key($model, $promptVersion, $inputHashSource);

        if (! $bypass && ($hit = $this->get($estateId, $key)) !== null) {
            return $hit + ['_cached' => true];
        }

        $value = $compute();
        $this->put($estateId, $key, $model, $promptVersion, $value, $ttlSeconds);

        return $value + ['_cached' => false];
    }
}
