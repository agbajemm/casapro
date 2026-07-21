<?php

namespace App\Modules\AI\Services;

use App\Modules\Core\Models\Estate;

/**
 * The single feature flag and budget authority (PLAYBOOK 7B.7, ai.md 5).
 *
 * Degradation ladder:
 *  - disabled        : no ANTHROPIC_API_KEY. Every surface renders the designed
 *                      "Connect CasaPro Intelligence" state, HTTP 200, never an error.
 *  - full            : all surfaces at their configured tier.
 *  - budget_warning  : >= warn_ratio (80%). HQ + estate admin alerted; no client
 *                      behaviour change.
 *  - budget_capped   : 100%. Interactive surfaces drop to the fast tier with a
 *                      subtle notice; non-interactive surfaces defer to the batch.
 */
class AiGate
{
    public function __construct(private AiMeter $meter) {}

    public function enabled(): bool
    {
        return filled(config('ai.key'));
    }

    public function dailyLimit(int $estateId): int
    {
        $estate = Estate::find($estateId);
        $planBudget = $estate?->plan?->ai_daily_token_budget;

        return (int) ($planBudget ?: config('ai.budgets.default_daily_tokens'));
    }

    public function usedTokens(int $estateId): int
    {
        return $this->meter->usedTokensToday($estateId);
    }

    public function percentUsed(int $estateId): float
    {
        $limit = $this->dailyLimit($estateId);

        return $limit > 0 ? round($this->usedTokens($estateId) / $limit * 100, 1) : 0.0;
    }

    /** ok | warning | exceeded */
    public function budgetState(int $estateId): string
    {
        $used = $this->usedTokens($estateId);
        $limit = $this->dailyLimit($estateId);
        $warn = (float) config('ai.budgets.warn_ratio', 0.8);

        if ($limit > 0 && $used >= $limit) {
            return 'exceeded';
        }

        if ($limit > 0 && $used >= $limit * $warn) {
            return 'warning';
        }

        return 'ok';
    }

    /** full | budget_warning | budget_capped | disabled */
    public function degradationTier(int $estateId): string
    {
        if (! $this->enabled()) {
            return 'disabled';
        }

        return match ($this->budgetState($estateId)) {
            'exceeded' => 'budget_capped',
            'warning' => 'budget_warning',
            default => 'full',
        };
    }

    /**
     * The effective model tier for a surface right now. Returns 'deferred' for a
     * non-interactive surface once capped (it runs in the overnight batch instead).
     */
    /**
     * Light chat surfaces stay live (dropped to the fast tier) at the cap; heavier
     * surfaces (manager copilot, all non-interactive) defer to the overnight batch,
     * matching the ai.md budget_capped example.
     */
    private const FAST_AT_CAP = ['concierge', 'tour_concierge'];

    public function effectiveTier(string $surface, int $estateId): string
    {
        $config = config("ai.surfaces.{$surface}");
        if (! $config) {
            return 'core';
        }

        if ($this->degradationTier($estateId) === 'budget_capped') {
            return in_array($surface, self::FAST_AT_CAP, true) ? 'fast' : 'deferred';
        }

        return $config['tier'];
    }

    /** Resolve the concrete model string for a surface, honouring degradation. */
    public function modelFor(string $surface, int $estateId): string
    {
        $tier = $this->effectiveTier($surface, $estateId);

        if ($tier === 'deferred') {
            $tier = config("ai.surfaces.{$surface}.tier", 'fast');
        }

        return (string) config("ai.models.{$tier}", config('ai.models.fast'));
    }

    public function isDegraded(string $surface, int $estateId): bool
    {
        return $this->degradationTier($estateId) === 'budget_capped';
    }

    /** Non-interactive surface that must defer to the overnight batch right now. */
    public function shouldDefer(string $surface, int $estateId): bool
    {
        return $this->effectiveTier($surface, $estateId) === 'deferred';
    }

    /** The client-facing surfaces map for GET /ai/status. */
    public function surfacesMap(int $estateId): array
    {
        return [
            'concierge' => $this->effectiveTier('concierge', $estateId),
            'manager_copilot' => $this->effectiveTier('manager_copilot', $estateId),
            'tour' => $this->effectiveTier('tour_concierge', $estateId),
        ];
    }

    public function notice(int $estateId): ?string
    {
        return $this->degradationTier($estateId) === 'budget_capped'
            ? 'Daily AI budget reached. Chat is running in a lighter mode; heavy tasks resume tonight.'
            : null;
    }
}
