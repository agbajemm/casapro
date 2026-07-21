<?php

namespace App\Modules\AI\Services;

use App\Modules\Core\Models\Estate;

/**
 * Composes the byte-stable, versioned estate system block (PLAYBOOK 7, 7B.1).
 *
 * Invariants that make caching correct:
 *  - No timestamps, no random ordering, no request-specific data inside the block.
 *  - Deterministic field order and canonicalised lists (sorted) so the bytes are
 *    identical across calls for the same estate + version.
 *  - Bumping CONTEXT_VERSION is the ONLY invalidation mechanism.
 *
 * The block carries a `cache_control` breakpoint so repeated calls read the cache.
 */
class EstateContextBuilder
{
    /** Bump to deliberately invalidate every estate context cache. */
    public const CONTEXT_VERSION = 'v1';

    /**
     * @return array<string,mixed> a single system text block with cache_control
     */
    public function build(int $estateId, bool $longTtl = false): array
    {
        $estate = Estate::find($estateId);

        $text = $estate ? $this->render($estate) : 'Estate context unavailable.';

        $block = [
            'type' => 'text',
            'text' => $text,
            'cache_control' => $this->cacheControl($longTtl),
        ];

        return $block;
    }

    public function version(): string
    {
        return self::CONTEXT_VERSION;
    }

    private function cacheControl(bool $longTtl): array
    {
        $control = ['type' => 'ephemeral'];

        if ($longTtl) {
            $control['ttl'] = config('ai.cache.long_ttl', '1h');
        }

        return $control;
    }

    private function render(Estate $estate): string
    {
        $settings = $estate->settings ?? [];

        $amenities = $this->canonicalList($settings['amenities'] ?? []);
        $houseRules = $this->canonicalList($settings['house_rules'] ?? []);
        $supports = $this->canonicalList($settings['support_contacts'] ?? []);

        $lines = [
            '# Estate context ('.self::CONTEXT_VERSION.')',
            'Name: '.$estate->name,
            'Type: '.$estate->type,
            'Tone of voice: '.($settings['tone_of_voice'] ?? 'warm, professional, concise'),
            'Currency: '.($settings['currency'] ?? 'NGN'),
            'Service charge policy: '.($settings['service_charge_policy'] ?? 'Service charge is billed per the estate cycle; figures come only from tool results.'),
            'Amenities: '.($amenities ? implode(', ', $amenities) : 'none listed'),
            'House rules digest:',
        ];

        foreach ($houseRules ?: ['Follow estate community guidelines.'] as $rule) {
            $lines[] = '- '.$rule;
        }

        $lines[] = 'Support contacts:';
        foreach ($supports ?: ['Estate management office'] as $contact) {
            $lines[] = '- '.$contact;
        }

        return implode("\n", $lines);
    }

    /** Sort + string-cast a list so its bytes are stable regardless of source order. */
    private function canonicalList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $value);
        sort($items, SORT_STRING);

        return array_values($items);
    }
}
