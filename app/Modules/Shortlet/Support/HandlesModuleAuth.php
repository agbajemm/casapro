<?php

namespace App\Modules\Shortlet\Support;

use App\Modules\Core\Models\PersonalAccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Authorization and step-up helpers shared by the B5 controllers. Policy
 * failures return the canonical { error: { code: "forbidden" } } envelope
 * (CONVENTIONS.md). steppedUp() reads the server-side window on the acting token
 * (SECURITY.md 3), never a client assertion, and denies under impersonation.
 */
trait HandlesModuleAuth
{
    protected function allows(Request $request, string $ability, mixed ...$args): bool
    {
        return Gate::forUser($request->user())->allows($ability, $args);
    }

    protected function policyAllows(Request $request, string $policyClass, string $method, mixed ...$args): bool
    {
        return (bool) app($policyClass)->{$method}($request->user(), ...$args);
    }

    protected function steppedUp(Request $request): bool
    {
        $token = $request->user()?->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return false;
        }

        if ($token->isImpersonation()) {
            return false;
        }

        return $token->isSteppedUp();
    }

    /**
     * Assert the acting token can act on this booking's stayer scope. The stayer
     * OTP token carries a stay:{occupancy_id} ability (B1 auth flow); a token
     * without it, or scoped to a different booking's occupancy, fails (SEC-P2-05,
     * shortlet.md stayer token scoping).
     */
    protected function tokenActsForBooking(Request $request, ?int $occupancyId): bool
    {
        if (! $occupancyId) {
            return false;
        }

        $token = $request->user()?->currentAccessToken();

        if ($token === null) {
            return false;
        }

        return $token->can('stay:'.$occupancyId);
    }
}
