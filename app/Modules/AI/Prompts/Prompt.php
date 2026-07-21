<?php

namespace App\Modules\AI\Prompts;

/**
 * A versioned prompt. All prompts live here as classes (PLAYBOOK 7 prompt
 * hygiene): no inline prompt strings in Services. The version participates in the
 * ai_cache key so a prompt change invalidates deterministic caches cleanly.
 */
interface Prompt
{
    public function version(): string;

    /** The surface key (config('ai.surfaces')). */
    public function surface(): string;

    /** Stable per-surface instruction text (cached region). */
    public function instruction(): string;

    /**
     * Few-shot exemplars as message arrays, kept inside the cached region.
     *
     * @return array<int, array<string,mixed>>
     */
    public function exemplars(): array;
}
