<?php

namespace App\Modules\HQ\Services;

use App\Modules\Core\Models\Estate;

/**
 * Resolves an estate's feature flags: plan defaults overlaid with per-estate
 * overrides (core.md 3.2). Returns the resolved map plus a source map naming
 * where each flag came from.
 */
class FeatureResolver
{
    public function resolve(Estate $estate): array
    {
        $planDefaults = $estate->plan?->features ?? [];
        $overrides = $estate->settings['feature_overrides'] ?? [];

        $resolved = $planDefaults;
        $source = [];
        foreach ($planDefaults as $key => $value) {
            $source[$key] = 'plan';
        }
        foreach ($overrides as $key => $value) {
            $resolved[$key] = $value;
            $source[$key] = 'override';
        }

        return ['resolved' => $resolved, 'source' => $source];
    }

    public function applyOverrides(Estate $estate, array $overrides): array
    {
        $settings = $estate->settings ?? [];
        $settings['feature_overrides'] = array_merge($settings['feature_overrides'] ?? [], $overrides);
        $estate->settings = $settings;
        $estate->save();

        return $this->resolve($estate);
    }
}
