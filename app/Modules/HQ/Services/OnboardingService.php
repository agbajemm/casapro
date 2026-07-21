<?php

namespace App\Modules\HQ\Services;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\EstateOnboarded;
use App\Modules\Core\Models\Estate;

/**
 * HQ estate onboarding wizard (core.md 2.1). Tracks step progression in the
 * estate settings and fires estate.onboarded when all steps complete.
 */
class OnboardingService
{
    public const STEPS = ['profile', 'plan', 'features', 'admin'];

    public function state(Estate $estate): array
    {
        $completed = $estate->settings['onboarding']['completed_steps'] ?? ['profile'];
        $next = collect(self::STEPS)->first(fn ($s) => ! in_array($s, $completed, true));

        return [
            'step' => $next ?? 'done',
            'completed_steps' => array_values($completed),
        ];
    }

    public function completeStep(Estate $estate, string $step): array
    {
        $settings = $estate->settings ?? [];
        $completed = $settings['onboarding']['completed_steps'] ?? ['profile'];

        if (! in_array($step, $completed, true)) {
            $completed[] = $step;
        }

        $settings['onboarding'] = ['completed_steps' => array_values($completed)];
        $estate->settings = $settings;

        // All steps done: activate the estate and fire the automation event.
        if (! array_diff(self::STEPS, $completed)) {
            $estate->status = 'active';
            $estate->save();

            app(AutomationDispatcher::class)->dispatch(new EstateOnboarded($estate->id, [
                'estate_id' => $estate->id,
                'plan_id' => $estate->plan_id,
            ]));
        } else {
            $estate->save();
        }

        return $this->state($estate);
    }
}
