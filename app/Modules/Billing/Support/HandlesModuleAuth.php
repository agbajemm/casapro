<?php

namespace App\Modules\Billing\Support;

use App\Modules\Core\Models\PersonalAccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Authorization and step-up helpers shared by B2 controllers. Policy failures
 * return the canonical { error: { code: "forbidden" } } envelope (CONVENTIONS.md)
 * rather than the framework default, so clients get a uniform shape.
 *
 * steppedUp() reads the server-side window on the acting token (SECURITY.md 3),
 * never a client assertion, and denies under impersonation.
 */
trait HandlesModuleAuth
{
    protected function allows(Request $request, string $ability, mixed ...$args): bool
    {
        return Gate::forUser($request->user())->allows($ability, $args);
    }

    /**
     * Invoke a specific policy method directly. Used where several policies share
     * a model (Meter drives MeterPolicy, MeterReadingPolicy, VendPolicy,
     * MeterSnapPolicy) or where the ability lives on a policy other than the one
     * Gate would resolve from the argument's class (checkout is on PaymentPolicy
     * but takes an Invoice).
     */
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
}
